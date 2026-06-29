<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum CourseTypeEnum: string implements HasLabel
{
    use EnumToArray;

    case FlippedLearning = 'flipped_learning';
    case Club = 'club';

    public function getLabel(): string
    {
        return match ($this) {
            self::FlippedLearning => '反轉學習',
            self::Club            => '俱樂部',
        };
    }
}
