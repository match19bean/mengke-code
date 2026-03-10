<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum RolesEnum: string implements HasLabel
{
    use EnumToArray;

    case SUPER_ADMIN = '超級管理者';
    case ADMIN = '管理者';
    case EDITOR = '編輯者';
    //    case VIEWER = '檢視者';
    case MEMBER = '會員';

    public function getLabel(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => '超級管理者',
            self::ADMIN       => '管理者',
            self::EDITOR      => '編輯者',
            //            self::VIEWER      => '檢視者',
            self::MEMBER => '會員',
        };
    }
}
