<?php

namespace App\Exceptions\Point;

use Exception;

class UnsupportedPointTypeException extends Exception
{
    public function __construct(string $message = '不支援的點數操作類型')
    {
        parent::__construct($message);
    }
}
