<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum CoursePrimaryTagEnum: string implements HasLabel
{
    use EnumToArray;

    case Listening = 'listening';
    case Speaking = 'speaking';
    case Reading = 'reading';
    case Writing = 'writing';
    case Culture = 'culture';
    case Exam = 'exam';

    public function getLabel(): string
    {
        return match ($this) {
            self::Listening => '聽力',
            self::Speaking => '口說',
            self::Reading => '閱讀',
            self::Writing => '寫作',
            self::Culture => '文化',
            self::Exam => '檢定',
        };
    }
}
