<?php

namespace App\Http\Controllers;

use App\Enums\RolesEnum;
use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Libraries\APILib;
use App\Models\Course;
use App\Models\CourseMeeting;
use App\Models\UserTeacher;
use App\Repositories\CourseRepository;
use App\Services\CourseService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

/**
 * 課程（Course）基本資料 API 控制器。
 *
 * GET（index / show）為公開端點，透過 auth('sanctum')->user() 取選擇性身分；
 * 寫入類（store / update / destroy）由 auth:sanctum 保護，並限定「本人老師或 admin」。
 * 讀取走 CourseRepository（含 eager load 防 N+1），寫入走 CourseService。
 */
class CourseController extends Controller
{
    private CourseService $courseService;

    private CourseRepository $courseRepository;

    public function __construct()
    {
        // 依專案慣例，相依物件於建構式內直接 new（非 DI）
        $this->courseService = new CourseService();
        $this->courseRepository = new CourseRepository();
    }

    /**
     * 列出課程（公開，token 選擇性）。
     *
     * Repository 已 eager load teacher / students / meetings；
     * 為讓內嵌的 CourseMeetingResource 能判斷 meeting_url，
     * 須將已載入關聯的 course 注入每一場 meeting，避免逐筆 lazy load（N+1）。
     */
    public function index(): JsonResponse
    {
        $courses = $this->courseRepository->paginate();

        // 為每門課的每場會議注入其所屬 course（含已載入的 teacher / students）
        $courses->getCollection()->each(function (Course $course): void {
            $course->meetings->each(
                fn (CourseMeeting $meeting) => $meeting->setRelation('course', $course)
            );
        });

        return APILib::SuccessReturn(
            CourseResource::collection($courses)->response()->getData(true)
        );
    }

    /**
     * 課程詳情（公開，token 選擇性）。
     *
     * 不使用 route model binding，改以 CourseRepository::findById() 查詢，
     * 查無此課程時統一回傳 APILib 的 404 ErrorReturn（見 findCourseOrFail()）。
     */
    public function show(string $course): JsonResponse
    {
        // 查無課程即丟出 404；findById 已 eager load teacher / students / meetings
        $course = $this->findCourseOrFail($course);

        // 內嵌會議共用同一個已載入關聯的 course，避免 Resource 內逐筆查詢
        $course->meetings->each(
            fn (CourseMeeting $meeting) => $meeting->setRelation('course', $course)
        );

        return APILib::SuccessReturn(
            (new CourseResource($course))->response()->getData(true)
        );
    }

    /**
     * 建立課程（限本人老師或 admin）。
     *
     * 建立時的權限以「傳入的 user_teacher_id 是否為本人」或「admin」判斷，
     * 避免老師冒用他人 user_teacher_id 建立課程。
     */
    public function store(StoreCourseRequest $request): JsonResponse
    {
        // 驗證建立者有權使用指定的授課老師身分
        $this->authorizeCreate((int) $request->validated()['user_teacher_id']);

        $course = $this->courseService->create($request->validated());

        // 回傳前補載關聯（建立者必為老師／admin，可取得完整資訊）
        $course->load(['teacher', 'students', 'meetings']);

        return APILib::SuccessReturn(
            (new CourseResource($course))->response()->getData(true)
        );
    }

    /**
     * 更新課程（限本人老師或 admin）。
     */
    public function update(UpdateCourseRequest $request, string $course): JsonResponse
    {
        // 查無課程先回 404，再做權限檢查
        $course = $this->findCourseOrFail($course);

        // 僅該課程本人老師或 admin 可更新
        $this->authorizeManage($course);

        $course = $this->courseService->update($course, $request->validated());

        $course->load(['teacher', 'students', 'meetings']);

        return APILib::SuccessReturn(
            (new CourseResource($course))->response()->getData(true)
        );
    }

    /**
     * 刪除課程（軟刪除，限本人老師或 admin）。
     */
    public function destroy(string $course): JsonResponse
    {
        // 查無課程先回 404，再做權限檢查
        $course = $this->findCourseOrFail($course);

        // 僅該課程本人老師或 admin 可刪除
        $this->authorizeManage($course);

        $this->courseService->delete($course);

        return APILib::SuccessReturn();
    }

    /**
     * 依主鍵取得課程，查無此課程時統一回傳 APILib 的 404 ErrorReturn。
     *
     * 沿用專案慣例，以 HttpResponseException 中斷流程並回傳統一錯誤格式
     * （比照 Service / FormRequest 的 APILib::ErrorReturn 寫法）；
     * findById 會一併 eager load teacher / students / meetings。
     */
    private function findCourseOrFail(string $courseId): Course
    {
        $course = $this->courseRepository->findById((int) $courseId);

        if ($course === null) {
            throw new HttpResponseException(
                APILib::ErrorReturn('CourseController', '查無此課程', '', 404)
            );
        }

        return $course;
    }

    /**
     * 建立課程時的授權檢查：admin，或指定的 user_teacher 屬於當前登入者本人。
     *
     * 老師身分不以 role 判斷，而是比對 UserTeacher.user_id 與當前登入者。
     */
    private function authorizeCreate(int $userTeacherId): void
    {
        // 選擇性 Sanctum 身分（理論上此端點已套 auth:sanctum，仍防禦性檢查）
        $user = auth('sanctum')->user();

        if ($user === null) {
            abort(403);
        }

        // admin 可代任何老師建立課程
        if ($user->hasRole(RolesEnum::SUPER_ADMIN) || $user->hasRole(RolesEnum::ADMIN)) {
            return;
        }

        // 非 admin：指定的授課老師必須是本人
        $teacher = UserTeacher::find($userTeacherId);

        if ($teacher !== null && $teacher->user_id === $user->id) {
            return;
        }

        abort(403);
    }

    /**
     * 更新／刪除課程時的授權檢查：僅該課程本人老師或 admin，否則回 403。
     *
     * 與 CourseMeetingController::authorizeManage() 規則一致。
     */
    private function authorizeManage(Course $course): void
    {
        $user = auth('sanctum')->user();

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

        abort(403);
    }
}
