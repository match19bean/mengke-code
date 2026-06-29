<?php

namespace App\Http\Controllers;

use App\Enums\RolesEnum;
use App\Http\Requests\CourseMeeting\StoreCourseMeetingRequest;
use App\Http\Requests\CourseMeeting\UpdateCourseMeetingRequest;
use App\Http\Resources\CourseMeetingResource;
use App\Libraries\APILib;
use App\Models\Course;
use App\Models\CourseMeeting;
use App\Services\CourseMeetingService;
use Illuminate\Http\JsonResponse;

/**
 * 課程會議（CourseMeeting）API 控制器。
 *
 * 所有方法皆巢狀於 Course（route model binding），並驗證 meeting 確實隸屬該 course。
 * GET（index / show）為公開端點，透過 auth('sanctum')->user() 取選擇性身分；
 * 寫入類（store / update / destroy）與開課（startMeeting）由 auth:sanctum 保護，
 * 並於 authorizeManage() 限定「該課程本人老師或 admin」才可操作。
 */
class CourseMeetingController extends Controller
{
    private CourseMeetingService $courseMeetingService;

    public function __construct()
    {
        // 依專案慣例，相依物件於建構式內直接 new（非 DI）
        $this->courseMeetingService = new CourseMeetingService();
    }

    /**
     * 列出指定課程的所有會議（公開，token 選擇性）。
     *
     * 以 start_at 倒序分頁；每筆 meeting 透過 setRelation 注入已載入 teacher / students 的
     * course，供 Resource 判斷 meeting_url 時避免 N+1 查詢。
     */
    public function index(Course $course): JsonResponse
    {
        // 預先載入 course 的 teacher / students，供 Resource 判斷連結回傳規則
        $course->loadMissing(['teacher', 'students']);

        $meetings = $course->meetings()
            ->latest('start_at')
            ->paginate(15);

        // 每筆會議共用同一個已載入關聯的 course，避免 Resource 內逐筆查詢
        $meetings->getCollection()->each(
            fn (CourseMeeting $meeting) => $meeting->setRelation('course', $course)
        );

        return APILib::SuccessReturn(
            CourseMeetingResource::collection($meetings)->response()->getData(true)
        );
    }

    /**
     * 顯示單一會議詳情（公開，token 選擇性）。
     */
    public function show(Course $course, CourseMeeting $meeting): JsonResponse
    {
        // 驗證 meeting 確實屬於該 course，否則回 404
        $this->ensureMeetingBelongsToCourse($course, $meeting);

        // 注入已載入 teacher / students 的 course，供 Resource 判斷連結
        $course->loadMissing(['teacher', 'students']);
        $meeting->setRelation('course', $course);

        return APILib::SuccessReturn(
            (new CourseMeetingResource($meeting))->response()->getData(true)
        );
    }

    /**
     * 建立一場會議（限本人老師或 admin），並由 Service 串接 Zoom 產生連結。
     */
    public function store(StoreCourseMeetingRequest $request, Course $course): JsonResponse
    {
        // 僅該課程本人老師或 admin 可建立會議
        $this->authorizeManage($course);

        $meeting = $this->courseMeetingService->create($course, $request->validated());

        // 注入 course 關聯供 Resource 判斷連結（建立者必為老師／admin，可取得 join_url）
        $course->loadMissing(['teacher', 'students']);
        $meeting->setRelation('course', $course);

        return APILib::SuccessReturn(
            (new CourseMeetingResource($meeting))->response()->getData(true)
        );
    }

    /**
     * 更新一場會議（限本人老師或 admin），並由 Service 同步 Zoom。
     */
    public function update(UpdateCourseMeetingRequest $request, Course $course, CourseMeeting $meeting): JsonResponse
    {
        // 驗證歸屬關係並檢查操作權限
        $this->ensureMeetingBelongsToCourse($course, $meeting);
        $this->authorizeManage($course);

        $meeting = $this->courseMeetingService->update($course, $meeting, $request->validated());

        // 注入 course 關聯供 Resource 判斷連結
        $course->loadMissing(['teacher', 'students']);
        $meeting->setRelation('course', $course);

        return APILib::SuccessReturn(
            (new CourseMeetingResource($meeting))->response()->getData(true)
        );
    }

    /**
     * 刪除一場會議（限本人老師或 admin），並由 Service 同步刪除 Zoom 會議。
     */
    public function destroy(Course $course, CourseMeeting $meeting): JsonResponse
    {
        // 驗證歸屬關係並檢查操作權限
        $this->ensureMeetingBelongsToCourse($course, $meeting);
        $this->authorizeManage($course);

        $this->courseMeetingService->delete($meeting);

        return APILib::SuccessReturn();
    }

    /**
     * 老師開課：即時取得 start_url（限本人老師或 admin）。
     *
     * 時間窗與 zoom_meeting_id 驗證由 Service::getStartUrl 處理（過早 422、未建連結 404）。
     */
    public function startMeeting(Course $course, CourseMeeting $meeting): JsonResponse
    {
        // 驗證歸屬關係並檢查操作權限（僅本人老師或 admin）
        $this->ensureMeetingBelongsToCourse($course, $meeting);
        $this->authorizeManage($course);

        $url = $this->courseMeetingService->getStartUrl($meeting);

        return APILib::SuccessReturn(['start_url' => $url]);
    }

    /**
     * 驗證會議確實隸屬於指定課程，否則回 404。
     *
     * 避免攻擊者以「A 課程 + B 課程的會議」組合存取不該屬於該課程的會議。
     */
    private function ensureMeetingBelongsToCourse(Course $course, CourseMeeting $meeting): void
    {
        if ($meeting->course_id !== $course->id) {
            abort(404);
        }
    }

    /**
     * 授權檢查：僅該課程本人老師或 admin 可進行寫入／開課操作，否則回 403。
     *
     * 老師身分不以角色（role）判斷，而是比對 course.teacher.user_id 與當前登入者；
     * admin 則以 SUPER_ADMIN / ADMIN 角色判斷。
     */
    private function authorizeManage(Course $course): void
    {
        // 選擇性 Sanctum 身分（未登入為 null）
        $user = auth('sanctum')->user();

        // 未登入一律拒絕
        if ($user === null) {
            abort(403);
        }

        // admin（超級管理者或管理者）可操作任何課程
        if ($user->hasRole(RolesEnum::SUPER_ADMIN) || $user->hasRole(RolesEnum::ADMIN)) {
            return;
        }

        // 本人老師：比對課程授課老師的 user_id 與當前登入者 id
        if ($course->teacher?->user_id === $user->id) {
            return;
        }

        // 既非 admin 也非本人老師，拒絕操作
        abort(403);
    }
}
