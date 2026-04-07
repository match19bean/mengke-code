<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum ActiveEnum: int implements HasLabel
{
    use EnumToArray;

    case TRUE = 1;
    case FALSE = 0;

    public function getLabel(): string
    {
        return match ($this) {
            self::TRUE  => '啟用',
            self::FALSE => '停用',
        };
    }
}
