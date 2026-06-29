<?php

use App\Mail\OtpCodeMail;
use App\Services\MailOtpService;
use Illuminate\Support\Facades\Mail;

it('send 會寄出含驗證碼的 OtpCodeMail', function () {
    Mail::fake();

    (new MailOtpService())->send('user@example.com', '654321');

    Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) {
        return $mail->hasTo('user@example.com') && $mail->code === '654321';
    });
});
