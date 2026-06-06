<?php

namespace App\Models;

use App\Enums\CourseMeetingStatusEnum;
use App\Traits\HasUlid;
use Database\Factories\CourseMeetingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 課程上課會議（單一場次）。
 *
 * 一門課（Course）可對應多場會議，持有 Zoom 會議資訊與上課時間，
 * 並負責「連結回傳」所需的 start_at / end_at 時間判斷。
 *
 * @use HasFactory<CourseMeetingFactory>
 */
class CourseMeeting extends Model
{
    use HasFactory;
    use HasUlid;
    use SoftDeletes;

    /**
     * 沿用專案慣例，欄位全開放批量賦值（由 Service / FormRequest 控制可寫入欄位）。
     */
    protected $guarded = [];

    /**
     * 欄位型別轉換。
     *
     * start_at / end_at 轉為 Carbon 以利時間窗判斷；
     * status 轉為 Enum 以保證狀態值合法。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'status' => CourseMeetingStatusEnum::class,
        ];
    }

    /**
     * 所屬課程（外鍵 course_id）。
     *
     * @return BelongsTo<Course, CourseMeeting>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }
}
