<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum CourseScheduleDayEnum: string implements HasLabel
{
    use EnumToArray;

    case Mon = 'mon';
    case Tue = 'tue';
    case Wed = 'wed';
    case Thu = 'thu';
    case Fri = 'fri';
    case Sat = 'sat';
    case Sun = 'sun';

    public function getLabel(): string
    {
        return match ($this) {
            self::Mon => '週一',
            self::Tue => '週二',
            self::Wed => '週三',
            self::Thu => '週四',
            self::Fri => '週五',
            self::Sat => '週六',
            self::Sun => '週日',
        };
    }
}
