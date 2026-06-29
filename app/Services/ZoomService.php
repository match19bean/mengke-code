<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Zoom 會議串接服務
 *
 * 透過 Zoom Server-to-Server OAuth 取得 access token，
 * 並封裝建立／更新／刪除會議及取得 start_url 的 REST API 呼叫。
 */
class ZoomService
{
    /**
     * Access token 快取的 key
     */
    private const ACCESS_TOKEN_CACHE_KEY = 'zoom.access_token';

    /**
     * 取得 Zoom API 的 access token（Server-to-Server OAuth）
     *
     * Token 有效期為 60 分鐘，這裡快取 55 分鐘（保留 5 分鐘緩衝），
     * 避免每次呼叫 API 都重新換發 token。
     *
     * @throws RuntimeException 當換發 token 失敗時拋出
     */
    public function getAccessToken(): string
    {
        // 命中快取直接回傳，未命中才向 Zoom 換發新 token
        return Cache::remember(self::ACCESS_TOKEN_CACHE_KEY, now()->addMinutes(55), function (): string {
            $response = Http::withBasicAuth(
                config('zoom.client_id'),
                config('zoom.client_secret')
            )
                ->asForm()
                ->post(config('zoom.token_url'), [
                    // Server-to-Server OAuth 固定使用 account_credentials 授權類型
                    'grant_type' => 'account_credentials',
                    'account_id' => config('zoom.account_id'),
                ]);

            if (! $response->successful()) {
                throw new RuntimeException('Zoom 取得 access token 失敗：' . $response->body());
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * 建立 Zoom 預約會議
     *
     * @param  string             $topic           會議主題
     * @param  \DateTimeInterface $startAt         上課開始時間
     * @param  int                $durationMinutes 會議時長（分鐘）
     * @return array{join_url: string, meeting_id: string} 學生用的永久連結與會議 ID
     *
     * @throws RuntimeException 當 Zoom API 回傳非 2xx 時拋出
     */
    public function createMeeting(string $topic, \DateTimeInterface $startAt, int $durationMinutes): array
    {
        $response = Http::withToken($this->getAccessToken())
            ->post(config('zoom.api_base_url') . '/users/me/meetings', [
                'topic' => $topic,
                // type=2 代表預約會議（scheduled meeting）
                'type'       => 2,
                'start_time' => $this->formatStartTime($startAt),
                'duration'   => $durationMinutes,
                'timezone'   => 'Asia/Taipei',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Zoom 建立會議失敗：' . $response->body());
        }

        return [
            'join_url' => (string) $response->json('join_url'),
            // meeting id 在 Zoom 回傳為數字，統一轉成字串以利後續儲存與比對
            'meeting_id' => (string) $response->json('id'),
        ];
    }

    /**
     * 更新 Zoom 會議資訊（同步主題／開始時間／時長）
     *
     * @param  string             $meetingId       Zoom 會議 ID
     * @param  string             $topic           會議主題
     * @param  \DateTimeInterface $startAt         上課開始時間
     * @param  int                $durationMinutes 會議時長（分鐘）
     *
     * @throws RuntimeException 當 Zoom API 回傳非 2xx 時拋出
     */
    public function updateMeeting(string $meetingId, string $topic, \DateTimeInterface $startAt, int $durationMinutes): void
    {
        $response = Http::withToken($this->getAccessToken())
            ->patch(config('zoom.api_base_url') . '/meetings/' . $meetingId, [
                'topic'      => $topic,
                'start_time' => $this->formatStartTime($startAt),
                'duration'   => $durationMinutes,
                'timezone'   => 'Asia/Taipei',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Zoom 更新會議失敗：' . $response->body());
        }
    }

    /**
     * 刪除 Zoom 會議
     *
     * @param  string $meetingId Zoom 會議 ID
     *
     * @throws RuntimeException 當 Zoom API 回傳非 2xx 時拋出
     */
    public function deleteMeeting(string $meetingId): void
    {
        $response = Http::withToken($this->getAccessToken())
            ->delete(config('zoom.api_base_url') . '/meetings/' . $meetingId);

        if (! $response->successful()) {
            throw new RuntimeException('Zoom 刪除會議失敗：' . $response->body());
        }
    }

    /**
     * 取得會議的 start_url（含 ZAK token，供老師開課使用）
     *
     * start_url 僅 2 小時效期，因此不入庫，由老師點擊開課按鈕時即時取得。
     *
     * @param  string $meetingId Zoom 會議 ID
     *
     * @throws RuntimeException 當 Zoom API 回傳非 2xx 時拋出
     */
    public function getStartUrl(string $meetingId): string
    {
        $response = Http::withToken($this->getAccessToken())
            ->get(config('zoom.api_base_url') . '/meetings/' . $meetingId);

        if (! $response->successful()) {
            throw new RuntimeException('Zoom 取得 start_url 失敗：' . $response->body());
        }

        return (string) $response->json('start_url');
    }

    /**
     * 將時間格式化為 Zoom 接受的 ISO8601 字串
     *
     * Zoom API 的 start_time 需符合 ISO8601 格式（例如 2026-06-10T19:00:00）。
     */
    private function formatStartTime(\DateTimeInterface $startAt): string
    {
        return $startAt->format('Y-m-d\TH:i:s');
    }
}
