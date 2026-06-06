<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

/**
 * 課程會議狀態列舉。
 *
 * 對應 course_meetings.status 欄位，標記單一場次會議的生命週期。
 */
enum CourseMeetingStatusEnum: string implements HasLabel
{
    use EnumToArray;

    case Scheduled = 'scheduled';
    case Started = 'started';
    case Ended = 'ended';
    case Cancelled = 'cancelled';

    /**
     * 取得狀態對應的繁體中文標籤。
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Scheduled => '排程中',
            self::Started => '進行中',
            self::Ended => '已結束',
            self::Cancelled => '已取消',
        };
    }
}
