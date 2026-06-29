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
    case LEARNING_PLANNER = '學習規劃師';
    case LEARNING_COUNSELOR = '學習諮商師';
    case LEARNING_ANALYST = '學習分析師';

    public function getLabel(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => '超級管理者',
            self::ADMIN       => '管理者',
            self::EDITOR      => '編輯者',
            //            self::VIEWER      => '檢視者',
            self::MEMBER             => '會員',
            self::LEARNING_PLANNER   => '學習規劃師',
            self::LEARNING_COUNSELOR => '學習諮商師',
            self::LEARNING_ANALYST   => '學習分析師',
        };
    }
}
