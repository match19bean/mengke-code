<?php

use App\Enums\RolesEnum;
use App\Models\Course;
use App\Models\CourseMeeting;
use App\Models\User;
use App\Models\UserStudent;
use App\Models\UserTeacher;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

/**
 * 建立一位老師（含 UserTeacher）並回傳其名下的一門課程。
 *
 * @return array{0: User, 1: UserTeacher, 2: Course}
 */
function cmMakeTeacherWithCourse(): array
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $teacher = UserTeacher::factory()->create(['user_id' => $user->id]);
    $course = Course::factory()->create(['user_teacher_id' => $teacher->id]);

    return [$user, $teacher, $course];
}

/**
 * 建立一位 admin 使用者。
 */
function cmMakeAdmin(): User
{
    $admin = User::factory()->create(['email_verified_at' => now()]);
    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    $admin->assignRole(RolesEnum::SUPER_ADMIN);

    return $admin;
}

/**
 * 將一位使用者以「已報名學生」身分加入指定課程，回傳該 User。
 */
function cmEnrollStudent(Course $course): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $student = UserStudent::factory()->create(['user_id' => $user->id]);
    $course->students()->attach($student->id, [
        'status' => 'active',
        'enrolled_at' => now(),
    ]);

    return $user;
}

/**
 * 攔截所有 Zoom API 呼叫，回傳固定的假資料，避免測試真打外部服務。
 */
function cmFakeZoom(): void
{
    // 前綴萬用字元：Http::fake 以含 scheme 的完整 URL 做比對，
    // 故以 '*' 開頭確保 https://... 也能命中。建立會議的 pattern 須在通用 meetings 之前。
    Http::fake([
        '*zoom.us/oauth/token' => Http::response(['access_token' => 'fake-token'], 200),
        '*/users/me/meetings' => Http::response([
            'id' => 987654321,
            'join_url' => 'https://zoom.us/j/987654321',
        ], 201),
        '*/meetings/*' => Http::response([
            'start_url' => 'https://zoom.us/s/987654321?zak=faketoken',
        ], 200),
    ]);
}

it('公開可列出課程的會議（不需登入）', function () {
    [, , $course] = cmMakeTeacherWithCourse();
    CourseMeeting::factory()->count(2)->create(['course_id' => $course->id]);

    $this->getJson("/api/courses/{$course->id}/meetings")
        ->assertOk()
        ->assertJsonPath('message', 'success');
});

it('未登入取得會議詳情時 meeting_url 為 null', function () {
    [, , $course] = cmMakeTeacherWithCourse();
    $meeting = CourseMeeting::factory()->create(['course_id' => $course->id]);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}")
        ->assertOk()
        ->assertJsonPath('data.data.meeting_url', null);
});

it('已報名學生於上課前 15 分鐘內可取得 join_url', function () {
    [, , $course] = cmMakeTeacherWithCourse();
    $meeting = CourseMeeting::factory()->startingSoon()->create(['course_id' => $course->id]);
    $student = cmEnrollStudent($course);

    Sanctum::actingAs($student);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}")
        ->assertOk()
        ->assertJsonPath('data.data.meeting_url', $meeting->join_url);
});

it('已報名學生在距上課還太早時取不到 join_url', function () {
    [, , $course] = cmMakeTeacherWithCourse();
    $meeting = CourseMeeting::factory()->farFuture()->create(['course_id' => $course->id]);
    $student = cmEnrollStudent($course);

    Sanctum::actingAs($student);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}")
        ->assertOk()
        ->assertJsonPath('data.data.meeting_url', null);
});

it('本人老師取得 join_url 不受上課時間限制', function () {
    [$teacherUser, , $course] = cmMakeTeacherWithCourse();
    // 即使距上課很久（farFuture），老師仍應拿得到 join_url
    $meeting = CourseMeeting::factory()->farFuture()->create(['course_id' => $course->id]);

    Sanctum::actingAs($teacherUser);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}")
        ->assertOk()
        ->assertJsonPath('data.data.meeting_url', $meeting->join_url);
});

it('未報名的登入者取不到 join_url', function () {
    [, , $course] = cmMakeTeacherWithCourse();
    $meeting = CourseMeeting::factory()->startingSoon()->create(['course_id' => $course->id]);
    $outsider = User::factory()->create(['email_verified_at' => now()]);

    Sanctum::actingAs($outsider);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}")
        ->assertOk()
        ->assertJsonPath('data.data.meeting_url', null);
});

it('本人老師可建立會議並串接 Zoom 寫回連結', function () {
    cmFakeZoom();
    [$teacherUser, , $course] = cmMakeTeacherWithCourse();

    Sanctum::actingAs($teacherUser);

    $this->postJson("/api/courses/{$course->id}/meetings", [
        'title' => '第 1 週',
        'start_at' => now()->addDay()->toDateTimeString(),
        'end_at' => now()->addDay()->addHours(2)->toDateTimeString(),
    ])->assertOk();

    // Zoom 回傳的 meeting_id / join_url 應已寫回資料庫
    $this->assertDatabaseHas('course_meetings', [
        'course_id' => $course->id,
        'zoom_meeting_id' => '987654321',
        'join_url' => 'https://zoom.us/j/987654321',
    ]);
});

it('未登入不可建立會議（401）', function () {
    [, , $course] = cmMakeTeacherWithCourse();

    $this->postJson("/api/courses/{$course->id}/meetings", [
        'start_at' => now()->addDay()->toDateTimeString(),
        'end_at' => now()->addDay()->addHours(2)->toDateTimeString(),
    ])->assertUnauthorized();
});

it('非本人老師不可建立會議（403）', function () {
    [, , $course] = cmMakeTeacherWithCourse();
    $other = User::factory()->create(['email_verified_at' => now()]);

    Sanctum::actingAs($other);

    $this->postJson("/api/courses/{$course->id}/meetings", [
        'start_at' => now()->addDay()->toDateTimeString(),
        'end_at' => now()->addDay()->addHours(2)->toDateTimeString(),
    ])->assertForbidden();
});

it('老師在上課前 2 小時內可取得 start_url', function () {
    cmFakeZoom();
    [$teacherUser, , $course] = cmMakeTeacherWithCourse();
    $meeting = CourseMeeting::factory()->startingSoon()->create(['course_id' => $course->id]);

    Sanctum::actingAs($teacherUser);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}/start-meeting")
        ->assertOk()
        ->assertJsonPath('data.start_url', 'https://zoom.us/s/987654321?zak=faketoken');
});

it('老師過早開課會回 422', function () {
    cmFakeZoom();
    [$teacherUser, , $course] = cmMakeTeacherWithCourse();
    $meeting = CourseMeeting::factory()->farFuture()->create(['course_id' => $course->id]);

    Sanctum::actingAs($teacherUser);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}/start-meeting")
        ->assertStatus(422);
});

it('非本人老師不可開課（403）', function () {
    [, , $course] = cmMakeTeacherWithCourse();
    $meeting = CourseMeeting::factory()->startingSoon()->create(['course_id' => $course->id]);
    $other = User::factory()->create(['email_verified_at' => now()]);

    Sanctum::actingAs($other);

    $this->getJson("/api/courses/{$course->id}/meetings/{$meeting->id}/start-meeting")
        ->assertForbidden();
});
