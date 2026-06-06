<?php
namespace App\Services;

use App\Libraries\APILib;
use App\Models\Course;
use App\Models\CourseMeeting;
use App\Repositories\CourseMeetingRepository;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 課程會議（CourseMeeting）商業邏輯層。
 *
 * 負責協調 CourseMeetingRepository（資料存取）與 ZoomService（Zoom 串接），
 * 處理會議的建立／更新／刪除，以及老師開課時即時取得 start_url。
 *
 * 依專案慣例，相依物件於建構式內直接 new（非 DI）。
 */
class CourseMeetingService
{
    private string $source;
    private CourseMeetingRepository $courseMeetingRepository;
    private ZoomService $zoomService;

    public function __construct()
    {
        $this->source                  = 'CourseMeetingService';
        $this->courseMeetingRepository = new CourseMeetingRepository();
        $this->zoomService             = new ZoomService();
    }

    /**
     * 建立一場課程會議，並嘗試同步建立 Zoom 會議。
     *
     * 流程：先建立本地會議記錄 → 呼叫 Zoom 建立會議 → 回填 join_url / zoom_meeting_id。
     * 若 Zoom API 失敗只記錄 Log，會議記錄仍保留（join_url / zoom_meeting_id 留空待補建），
     * 避免因外部服務異常導致整筆建立失敗。
     *
     * @param  array<string, mixed>  $data  會議欄位（title / start_at / end_at / status…）
     */
    public function create(Course $course, array $data): CourseMeeting
    {
        // 先建立本地記錄，確保即使 Zoom 失敗資料仍落地
        $meeting = $this->courseMeetingRepository->createForCourse($course, $data);

        // 會議標題未指定時沿用課程名稱
        $topic    = $data['title'] ?? $course->title;
        $duration = $this->calculateDurationMinutes($meeting->start_at, $meeting->end_at);

        try {
            // 呼叫 Zoom 建立預約會議，成功才回填連結資訊
            $zoom = $this->zoomService->createMeeting($topic, $meeting->start_at, $duration);

            $this->courseMeetingRepository->updateMeetingInfo(
                $meeting,
                $zoom['join_url'],
                $zoom['meeting_id'],
            );
        } catch (Throwable $e) {
            // Zoom 失敗不中斷流程，僅記錄 Log 供後續補建
            Log::error('Zoom 建立會議失敗，會議記錄已保留', [
                'meeting_id' => $meeting->id,
                'message'    => $e->getMessage(),
            ]);
        }

        // 回傳最新狀態（含可能已回填的 Zoom 資訊）
        return $meeting->refresh();
    }

    /**
     * 更新一場課程會議，並在已有 Zoom 會議時同步更新 Zoom。
     *
     * 若該會議尚未成功建立 Zoom 會議（zoom_meeting_id 為空），則僅更新本地記錄。
     * Zoom 同步失敗只記錄 Log，不影響本地更新結果。
     *
     * @param  array<string, mixed>  $data  欲更新的會議欄位
     */
    public function update(Course $course, CourseMeeting $meeting, array $data): CourseMeeting
    {
        // 先更新本地記錄
        $meeting->update($data);
        $meeting->refresh();

        // 僅在已有對應 Zoom 會議時才同步
        if (! empty($meeting->zoom_meeting_id)) {
            // 標題未指定時沿用課程名稱
            $topic    = $data['title'] ?? $meeting->title ?? $course->title;
            $duration = $this->calculateDurationMinutes($meeting->start_at, $meeting->end_at);

            try {
                $this->zoomService->updateMeeting(
                    $meeting->zoom_meeting_id,
                    $topic,
                    $meeting->start_at,
                    $duration,
                );
            } catch (Throwable $e) {
                // Zoom 同步失敗不中斷流程，僅記錄 Log
                Log::error('Zoom 更新會議失敗，本地記錄已更新', [
                    'meeting_id'      => $meeting->id,
                    'zoom_meeting_id' => $meeting->zoom_meeting_id,
                    'message'         => $e->getMessage(),
                ]);
            }
        }

        return $meeting;
    }

    /**
     * 刪除一場課程會議，並同步刪除對應的 Zoom 會議。
     *
     * 先嘗試刪除 Zoom 會議（僅在 zoom_meeting_id 存在時呼叫），
     * Zoom 失敗只記錄 Log，最後一律刪除本地記錄（soft delete）。
     */
    public function delete(CourseMeeting $meeting): void
    {
        // 有對應 Zoom 會議才呼叫遠端刪除
        if (! empty($meeting->zoom_meeting_id)) {
            try {
                $this->zoomService->deleteMeeting($meeting->zoom_meeting_id);
            } catch (Throwable $e) {
                // Zoom 刪除失敗不中斷流程，仍刪除本地記錄
                Log::error('Zoom 刪除會議失敗，仍刪除本地記錄', [
                    'meeting_id'      => $meeting->id,
                    'zoom_meeting_id' => $meeting->zoom_meeting_id,
                    'message'         => $e->getMessage(),
                ]);
            }
        }

        $meeting->delete();
    }

    /**
     * 取得老師開課用的即時 start_url（含 ZAK token，2 小時有效）。
     *
     * 時間窗驗證：僅 now ∈ [start_at − teacher_start_lead_hours 小時, end_at] 內可取得，
     * 過早則回傳 422（避開 ZAK token 2 小時過期問題）；zoom_meeting_id 為空回傳 404。
     *
     * @throws HttpResponseException 過早（422）或尚未建立 Zoom 會議（404）時拋出
     */
    public function getStartUrl(CourseMeeting $meeting): string
    {
        $now = now();

        // 老師可提前開課的小時數，由設定檔控制
        $leadHours   = (int) config('zoom.teacher_start_lead_hours');
        $windowStart = Carbon::parse($meeting->start_at)->subHours($leadHours);
        $windowEnd   = Carbon::parse($meeting->end_at);

        // 過早呼叫：尚未進入可開課時間窗
        if ($now->lt($windowStart)) {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: '尚未開放，請於上課前 2 小時內開課',
                    httpCode: 422,
                )
            );
        }

        // 尚未成功建立 Zoom 會議，無法取得 start_url
        if (empty($meeting->zoom_meeting_id)) {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: '此會議尚未建立 Zoom 連結',
                    httpCode: 404,
                )
            );
        }

        // 通過驗證，向 Zoom 即時換取 start_url
        return $this->zoomService->getStartUrl($meeting->zoom_meeting_id);
    }

    /**
     * 計算會議時長（分鐘），供 Zoom API 的 duration 參數使用。
     *
     * 以 start_at 至 end_at 的分鐘差計算；若資料異常導致差值非正，
     * 至少回傳 1 分鐘以滿足 Zoom 對 duration 的最小值要求。
     */
    private function calculateDurationMinutes(\DateTimeInterface $startAt, \DateTimeInterface $endAt): int
    {
        $minutes = Carbon::parse($startAt)->diffInMinutes(Carbon::parse($endAt));

        return max(1, (int) $minutes);
    }
}
