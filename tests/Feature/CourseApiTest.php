<?php

use App\Enums\RolesEnum;
use App\Models\Course;
use App\Models\User;
use App\Models\UserTeacher;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

/**
 * 建立一位具 admin 角色的使用者。
 */
function makeCourseAdmin(): User
{
    $admin = User::factory()->create(['email_verified_at' => now()]);
    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    $admin->assignRole(RolesEnum::SUPER_ADMIN);

    return $admin;
}

/**
 * 建立一位老師（含對應的 UserTeacher profile），回傳 [User, UserTeacher]。
 *
 * @return array{0: User, 1: UserTeacher}
 */
function makeCourseTeacher(): array
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $teacher = UserTeacher::factory()->create(['user_id' => $user->id]);

    return [$user, $teacher];
}

it('公開可取得課程列表（不需登入）', function () {
    Course::factory()->count(2)->create();

    $this->getJson('/api/courses')
        ->assertOk()
        ->assertJsonPath('message', 'success');
});

it('公開可取得課程詳情（含 meetings 欄位）', function () {
    $course = Course::factory()->create();

    $this->getJson("/api/courses/{$course->id}")
        ->assertOk()
        ->assertJsonPath('data.data.id', $course->id)
        ->assertJsonPath('data.data.title', $course->title);
});

it('查無課程詳情時回傳 404（APILib ErrorReturn 格式）', function () {
    // 不存在的課程主鍵
    $this->getJson('/api/courses/999999')
        ->assertStatus(404)
        ->assertJsonPath('source', 'CourseController')
        ->assertJsonPath('message', '查無此課程');
});

it('更新不存在的課程時回傳 404', function () {
    [$user] = makeCourseTeacher();

    Sanctum::actingAs($user);

    $this->putJson('/api/courses/999999', ['title' => '更新不存在的課程'])
        ->assertStatus(404)
        ->assertJsonPath('source', 'CourseController')
        ->assertJsonPath('message', '查無此課程');
});

it('刪除不存在的課程時回傳 404', function () {
    [$user] = makeCourseTeacher();

    Sanctum::actingAs($user);

    $this->deleteJson('/api/courses/999999')
        ->assertStatus(404)
        ->assertJsonPath('source', 'CourseController')
        ->assertJsonPath('message', '查無此課程');
});

it('未登入不可建立課程（401）', function () {
    [, $teacher] = makeCourseTeacher();

    $this->postJson('/api/courses', [
        'user_teacher_id' => $teacher->id,
        'title'           => '測試課程',
    ])->assertUnauthorized();
});

it('老師不可用他人 user_teacher_id 建立課程（403）', function () {
    [$userA] = makeCourseTeacher();
    [, $teacherB] = makeCourseTeacher();

    Sanctum::actingAs($userA);

    $this->postJson('/api/courses', [
        'user_teacher_id' => $teacherB->id,
        'title'           => '冒用他人身分的課程',
    ])->assertForbidden();
});

it('本人老師可建立自己的課程', function () {
    [$user, $teacher] = makeCourseTeacher();

    Sanctum::actingAs($user);

    $this->postJson('/api/courses', [
        'user_teacher_id' => $teacher->id,
        'title'           => '我的日文課',
    ])->assertOk()
        ->assertJsonPath('data.data.title', '我的日文課');

    $this->assertDatabaseHas('courses', [
        'title'           => '我的日文課',
        'user_teacher_id' => $teacher->id,
    ]);
});

it('admin 可代任何老師建立課程', function () {
    $admin = makeCourseAdmin();
    [, $teacher] = makeCourseTeacher();

    Sanctum::actingAs($admin);

    $this->postJson('/api/courses', [
        'user_teacher_id' => $teacher->id,
        'title'           => '由管理員建立',
    ])->assertOk();
});

it('建立課程時缺少必填欄位會驗證失敗', function () {
    [$user] = makeCourseTeacher();

    Sanctum::actingAs($user);

    // 缺 user_teacher_id 與 title
    $this->postJson('/api/courses', [])
        ->assertStatus(500); // 專案 APILib::ErrorReturn 預設以 500 回傳驗證錯誤訊息
});

it('非本人老師不可更新課程（403）', function () {
    [$userA, $teacherA] = makeCourseTeacher();
    [$userB] = makeCourseTeacher();
    $course = Course::factory()->create(['user_teacher_id' => $teacherA->id]);

    Sanctum::actingAs($userB);

    $this->putJson("/api/courses/{$course->id}", ['title' => '惡意更新'])
        ->assertForbidden();
});

it('本人老師可更新自己的課程', function () {
    [$user, $teacher] = makeCourseTeacher();
    $course = Course::factory()->create(['user_teacher_id' => $teacher->id]);

    Sanctum::actingAs($user);

    $this->putJson("/api/courses/{$course->id}", ['title' => '更新後標題'])
        ->assertOk()
        ->assertJsonPath('data.data.title', '更新後標題');
});

it('本人老師可刪除自己的課程（軟刪除）', function () {
    [$user, $teacher] = makeCourseTeacher();
    $course = Course::factory()->create(['user_teacher_id' => $teacher->id]);

    Sanctum::actingAs($user);

    $this->deleteJson("/api/courses/{$course->id}")->assertOk();

    $this->assertSoftDeleted('courses', ['id' => $course->id]);
});
