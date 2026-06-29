<?php

namespace App\Http\Controllers;

use App\Http\Requests\Test\SendMailRequest;
use App\Http\Requests\Test\SendSmsRequest;
use App\Libraries\APILib;
use App\Services\SMSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TestController extends Controller
{
    /**
     * 測試簡訊發送：直接帶入手機與訊息內容，走正式 SMSService 管道。
     */
    public function sendSms(SendSmsRequest $request): JsonResponse
    {
        return (new SMSService())->Send(
            (string) Str::uuid(),
            'test',
            $request->validated('phone'),
            '測試簡訊',
            $request->validated('message'),
        );
    }

    /**
     * 測試信件發送：自訂主旨與內容（內容以 HTML 寄出）。
     */
    public function sendMail(SendMailRequest $request): JsonResponse
    {
        Mail::html($request->validated('message'), function ($mail) use ($request): void {
            $mail->to($request->validated('email'))
                ->subject($request->validated('subject'));
        });

        return APILib::SuccessReturn([
            'email'   => $request->validated('email'),
            'subject' => $request->validated('subject'),
        ]);
    }
}
