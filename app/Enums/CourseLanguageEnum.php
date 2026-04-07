<?php

namespace App\Enums;

use App\Traits\EnumToArray;
use Filament\Support\Contracts\HasLabel;

enum CourseLanguageEnum: string implements HasLabel
{
    use EnumToArray;

    case ZhTw = 'zh-TW';
    case Ja = 'ja';
    case En = 'en';
    case Ko = 'ko';
    case Es = 'es';
    case De = 'de';
    case Fr = 'fr';

    public function getLabel(): string
    {
        return match ($this) {
            self::ZhTw => '中文',
            self::Ja => '日文',
            self::En => '英文',
            self::Ko => '韓文',
            self::Es => '西班牙文',
            self::De => '德文',
            self::Fr => '法文',
        };
    }
}
