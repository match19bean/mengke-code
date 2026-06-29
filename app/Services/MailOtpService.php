<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use Illuminate\Support\Facades\Mail;

class MailOtpService
{
    public function send(string $email, string $code): void
    {
        Mail::to($email)->send(new OtpCodeMail($code));
    }
}
