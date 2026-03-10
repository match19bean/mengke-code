<?php

namespace App\Exceptions\Point;

use Exception;

class HasNoRelatedToPointException extends Exception
{
    public function __construct()
    {
        parent::__construct("模型未實作點數功能");
    }
}
