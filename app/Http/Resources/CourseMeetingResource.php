<?php

namespace App\Http\Resources;

use App\Enums\RolesEnum;
use App\Models\Course;
use App\Models\CourseMeeting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 上課會議（CourseMeeting）API 輸出格式。
 *
 * meeting_url 欄位會依「請求者身分 + 當前時間」動態決定是否回傳 join_url，
 * 詳見 resolveMeetingUrl()。
 *
 * @mixin CourseMeeting
 */
class CourseMeetingResource extends JsonResource
{
    /**
     * 轉換為陣列輸出。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ulid' => $this->ulid,
            'title' => $this->title,
            'start_at' => $this->start_at,
            'end_at' => $this->end_at,
            'status' => $this->status,
            // meeting_url 不直接輸出 DB 的 join_url，須經身分 + 時間窗判斷
            'meeting_url' => $this->resolveMeetingUrl($request),
        ];
    }

    /**
     * 依請求者身分與當前時間，決定本場會議是否回傳 join_url。
     *
     * 判斷順序（任一條件成立即回傳結果，否則往下）：
     *   1. 未登入                                    → null（訪客不得取得連結）
     *   2. admin 或 該課程本人老師                    → join_url（不受時間限制）
     *   3. 已報名學生 且 now ∈ [start_at − N 分鐘, end_at] → join_url，否則 null
     *   4. 其他已登入但未報名者                        → null
     *
     * 為避免 N+1，老師／學生判斷皆透過已 load 的 course 關聯
     * （course.teacher、course.students）取用，上層 Repository 已負責 eager load。
     */
    private function resolveMeetingUrl(Request $request): ?string
    {
        // 選擇性 Sanctum 驗證：明確指定 sanctum guard 以主動解析 bearer token。
        // 公開 GET 端點未套 auth:sanctum middleware，若用預設 guard（web）會取不到
        // 透過 token 登入的使用者，導致學生／老師拿不到 join_url。
        $user = $request->user('sanctum');

        // 1. 未登入一律不給連結
        if ($user === null) {
            return null;
        }

        $course = $this->resource->course;

        // 2. admin 或 該課程本人老師：不受上課時間限制
        if ($this->isAdmin($user) || $this->isCourseTeacher($course, $user)) {
            return $this->join_url;
        }

        // 3. 已報名學生：僅在開課時間窗內才回傳連結
        if ($this->isEnrolledStudent($course, $user)) {
            // 開放時間窗下緣：start_at 往前推 N 分鐘（避免學生提早卡在門外）
            $leadMinutes = (int) config('zoom.student_join_lead_minutes');
            $windowStart = $this->start_at?->copy()->subMinutes($leadMinutes);
            $windowEnd = $this->end_at;
            $now = now();

            // now 必須落在 [start_at − N 分鐘, end_at] 之間才回傳 join_url
            if ($windowStart !== null && $windowEnd !== null
                && $now->betweenIncluded($windowStart, $windowEnd)) {
                return $this->join_url;
            }

            return null;
        }

        // 4. 其他已登入但未報名者
        return null;
    }

    /**
     * 是否為平台管理員（SUPER_ADMIN 或 ADMIN）。
     * 老師身分不以 role 判斷，故此處僅處理 admin。
     */
    private function isAdmin(User $user): bool
    {
        return $user->hasRole(RolesEnum::SUPER_ADMIN)
            || $user->hasRole(RolesEnum::ADMIN);
    }

    /**
     * 是否為該課程的授課老師本人。
     * 透過 course.teacher（UserTeacher）的 user_id 與當前 user 比對，
     * 不可用 role 判斷（系統無 teacher 角色）。
     */
    private function isCourseTeacher(?Course $course, User $user): bool
    {
        return $course?->teacher?->user_id === $user->id;
    }

    /**
     * 是否為已報名本課程的學生。
     * 比對 course.students（UserStudent）任一筆的 user_id 是否等於當前 user。
     */
    private function isEnrolledStudent(?Course $course, User $user): bool
    {
        if ($course === null) {
            return false;
        }

        // course.students 已由上層 eager load，contains 走記憶體比對避免額外查詢
        return $course->students->contains(
            fn ($student): bool => $student->user_id === $user->id
        );
    }
}
