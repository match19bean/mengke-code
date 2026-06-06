<?php

namespace App\Repositories;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 課程資料存取層。
 *
 * 沿用專案既有 Repository 基底（Repository + RepositoryTrait），
 * 負責 Course 模型的查詢與分頁，並統一處理關聯的 eager load 以避免 N+1。
 */
class CourseRepository extends Repository
{
    use RepositoryTrait;

    /**
     * 指定本 Repository 操作的模型類別。
     */
    public function model(): string
    {
        return Course::class;
    }

    /**
     * 分頁取得課程列表。
     *
     * 一併載入 teacher / students / meetings，
     * 因為列表與 Resource 都會用到（meeting_url 需依老師、報名學生身分判斷），
     * 預先 eager load 可避免逐筆查詢造成的 N+1。
     *
     * @param  int  $perPage  每頁筆數
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->with(['teacher', 'students', 'meetings'])
            ->paginate($perPage);
    }

    /**
     * 依主鍵取得單一課程，找不到時回傳 null。
     *
     * 使用 load() 對查得的模型補載關聯，
     * 確保詳情頁（CourseResource）所需的 teacher / students / meetings 一次取齊。
     *
     * @param  int  $id  課程主鍵
     */
    public function findById(int $id): ?Course
    {
        $course = $this->model->find($id);

        // 找不到課程時直接回傳 null，由上層 Service 決定如何處理（例如丟 404）
        if ($course === null) {
            return null;
        }

        // 補載詳情所需關聯，meeting_url 判斷需要 teacher 與 students
        $course->load(['teacher', 'students', 'meetings']);

        return $course;
    }
}
