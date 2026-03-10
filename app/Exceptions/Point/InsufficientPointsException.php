<?php

namespace App\Exceptions\Point;

use Exception;

class InsufficientPointsException extends Exception
{
    public function __construct()
    {
        parent::__construct("可使用點數不足");
    }
}
