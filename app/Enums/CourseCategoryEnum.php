<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum CourseCategoryEnum: string implements HasLabel
{
    use EnumToArray;

    case HomeTutor = 'home_tutor';
    case Club = 'club';
    case Intensive = 'intensive';
    case Live = 'live';

    public function getLabel(): string
    {
        return match ($this) {
            self::HomeTutor => '家教',
            self::Club => '聚樂部',
            self::Intensive => '綜合養成',
            self::Live => '即時直播',
        };
    }
}
