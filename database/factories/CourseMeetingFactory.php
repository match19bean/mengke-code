<?php

namespace Database\Factories;

use App\Enums\CourseMeetingStatusEnum;
use App\Models\Course;
use App\Models\CourseMeeting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseMeeting>
 */
class CourseMeetingFactory extends Factory
{
    protected $model = CourseMeeting::class;

    /**
     * 預設產生一場「未來」的排程會議，並帶入模擬的 Zoom 連結資訊。
     *
     * start_at 取未來時間、end_at 為其後 2 小時，方便測試時間窗判斷；
     * 需要驗證「上課前 15 分鐘」等情境時，於測試中以 state 覆寫 start_at / end_at。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // 起始時間落在未來 1~10 天，避免與「已開始」情境混淆
        $startAt = fake()->dateTimeBetween('+1 day', '+10 days');
        $endAt = (clone $startAt)->modify('+2 hours');

        return [
            'course_id' => Course::factory(),
            'title' => fake()->sentence(3),
            'start_at' => $startAt,
            'end_at' => $endAt,
            // 模擬 Zoom 建立成功後寫回的資訊
            'zoom_meeting_id' => (string) fake()->numerify('##########'),
            'join_url' => 'https://zoom.us/j/'.fake()->numerify('##########'),
            'status' => CourseMeetingStatusEnum::Scheduled->value,
            'created_by' => 1,
        ];
    }

    /**
     * state：即將開始的會議（now ~ start_at 在學生可加入的 15 分鐘窗內）。
     *
     * 用於測試「已報名學生於上課前 15 分鐘內可取得 join_url」。
     */
    public function startingSoon(): self
    {
        return $this->state(fn (): array => [
            'start_at' => now()->addMinutes(5),
            'end_at' => now()->addHours(2),
        ]);
    }

    /**
     * state：尚早的會議（距 start_at 還很久，超出所有時間窗）。
     *
     * 用於測試「太早時學生取不到 join_url、老師取不到 start_url」。
     */
    public function farFuture(): self
    {
        return $this->state(fn (): array => [
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHours(2),
        ]);
    }
}
