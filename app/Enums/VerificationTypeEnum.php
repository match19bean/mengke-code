<?php

namespace App\Enums;

use App\Traits\EnumToArray;

enum VerificationTypeEnum: string
{
    use EnumToArray;

    case Sms = 'sms';
    case Email = 'email';
}
