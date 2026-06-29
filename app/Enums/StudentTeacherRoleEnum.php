<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum StudentTeacherRoleEnum: string implements HasLabel
{
    use EnumToArray;

    case Planner = 'learning_planner';
    case Counselor = 'learning_counselor';
    case Analyst = 'learning_analyst';

    public function getLabel(): string
    {
        return match ($this) {
            self::Planner   => '學習規劃師',
            self::Counselor => '學習諮商師',
            self::Analyst   => '學習分析師',
        };
    }
}
