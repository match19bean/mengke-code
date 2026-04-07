<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum CourseDifficultyEnum: string implements HasLabel
{
    use EnumToArray;

    case A1A2 = 'A1-A2';
    case B1B2 = 'B1-B2';
    case C1Plus = 'C1+';

    public function getLabel(): string
    {
        return match ($this) {
            self::A1A2 => 'A1-A2',
            self::B1B2 => 'B1-B2',
            self::C1Plus => 'C1以上',
        };
    }
}
