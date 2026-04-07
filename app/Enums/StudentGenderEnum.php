<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum StudentGenderEnum: string implements HasLabel
{
    use EnumToArray;

    case Male = 'male';
    case Female = 'female';
    case Other = 'other';
    case Unset = 'unset';

    public function getLabel(): string
    {
        return match ($this) {
            self::Male => '男',
            self::Female => '女',
            self::Other => '其他',
            self::Unset => '未設定',
        };
    }
}
