<?php
namespace App\Repositories;

use App\Models\Course;
use App\Models\CourseMeeting;

/**
 * 課程會議（CourseMeeting）資料存取層。
 *
 * 沿用專案既有 Repository 基底（Repository + RepositoryTrait），
 * 比照 UserRepository / SocialMapRepository 的寫法。
 */
class CourseMeetingRepository extends Repository
{
    use RepositoryTrait;

    /**
     * 指定此 Repository 對應的 Eloquent Model。
     */
    public function model(): string
    {
        return CourseMeeting::class;
    }

    /**
     * 為指定課程建立一場會議。
     *
     * 透過 $course->meetings() 關聯建立，course_id 會由關聯自動帶入，
     * 不需在 $data 內手動指定外鍵。
     *
     * @param  array<string, mixed>  $data  會議欄位（title / start_at / end_at / status…）
     */
    public function createForCourse(Course $course, array $data): CourseMeeting
    {
        // 以 HasMany 關聯建立，確保 course_id 正確掛在該課程下
        return $course->meetings()->create($data);
    }

    /**
     * 回填 Zoom 會議資訊（建立 Zoom 會議成功後使用）。
     *
     * join_url 給學生使用、永久有效；zoom_meeting_id 用於後續 Zoom API 呼叫。
     * 允許為 null：Zoom API 失敗時會議記錄仍保留，僅這兩個欄位留空待補建。
     */
    public function updateMeetingInfo(CourseMeeting $meeting, ?string $joinUrl, ?string $meetingId): void
    {
        $meeting->update([
            'join_url' => $joinUrl,
            'zoom_meeting_id' => $meetingId,
        ]);
    }
}
