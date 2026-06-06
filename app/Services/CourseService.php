<?php

namespace App\Services;

use App\Models\Course;
use App\Repositories\CourseRepository;

/**
 * 課程基本資料的業務邏輯層。
 *
 * 比照 AuthService 的寫法：建構式內直接 new Repository（非 DI），
 * 並持有 $source 作為錯誤回應來源標記。
 * 本 Service 僅處理 Course 本身的 CRUD；會議（CourseMeeting）相關邏輯
 * 由 CourseMeetingService 負責，兩者互不耦合。
 */
class CourseService
{
    /**
     * 錯誤回應來源標記，統一交給 APILib::ErrorReturn 使用。
     */
    private string $source;

    /**
     * 課程資料存取層。
     */
    private CourseRepository $courseRepository;

    public function __construct()
    {
        $this->source           = 'CourseService';
        $this->courseRepository = new CourseRepository();
    }

    /**
     * 建立一門課程。
     *
     * ulid 由 Course 模型的 HasUlid trait 於建立時自動帶入，故此處不需手動產生；
     * 另外補上 created_by 以記錄建立者（未登入情境下為 null）。
     *
     * @param  array<string, mixed>  $data  已通過 FormRequest 驗證的課程欄位
     */
    public function create(array $data): Course
    {
        // 記錄建立者；走 Filament 後台或未登入情境時 auth()->id() 可能為 null
        $data['created_by'] = auth()->id();

        // RepositoryTrait::create() 回傳型別為 object，這裡明確標註回傳 Course
        /** @var Course $course */
        $course = $this->courseRepository->create($data);

        return $course;
    }

    /**
     * 更新一門課程。
     *
     * 直接對傳入的模型實例套用更新，並補記更新者 updated_by。
     *
     * @param  array<string, mixed>  $data  已通過 FormRequest 驗證的課程欄位
     */
    public function update(Course $course, array $data): Course
    {
        // 記錄更新者，方便後台稽核誰最後異動了課程
        $data['updated_by'] = auth()->id();

        $course->update($data);

        // 重新整理以取得資料庫中的最新狀態（含資料庫端的預設值／cast 結果）
        return $course->refresh();
    }

    /**
     * 刪除一門課程（軟刪除）。
     *
     * Course 模型使用 SoftDeletes，delete() 僅寫入 deleted_at，
     * 不會真正移除資料；關聯的 course_meetings 由資料庫外鍵 cascadeOnDelete 處理。
     */
    public function delete(Course $course): void
    {
        $course->delete();
    }
}
