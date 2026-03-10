<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as BaseVerifier;

class VerifyCsrfToken extends BaseVerifier
{
    // 不再附帶 XSRF-TOKEN cookie
    protected $addHttpCookie = false;
}
