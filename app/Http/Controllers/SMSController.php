<?php

namespace App\Http\Controllers;

use App\Libraries\APILib;
use App\Services\SMSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SMSController extends Controller
{
    private SMSService $SMSService;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->SMSService = new SMSService();
    }

    public function SendSMS(Request $request): JsonResponse
    {
        $systemId = $request->systemId ?? '';
        $systemName = $request->systemName ?? '';
        $phone = $request->phone ?? '';
        $subject = $request->subject ?? '';
        $message = $request->message ?? '';

        if ($systemId == "") {
            return APILib::ErrorReturn('SMS', '缺少 systemId', '', 422);
        } elseif ($systemName == "") {
            return APILib::ErrorReturn('SMS', '缺少 systemName', '', 422);
        } elseif ($phone == "") {
            return APILib::ErrorReturn('SMS', '缺少手機號碼', '', 422);
        } elseif (! APILib::verityPhone($phone)) {
            return APILib::ErrorReturn('SMS', '手機號碼格式錯誤，僅接受台灣手機 09XXXXXXXX', '', 422);
        } elseif ($message == "") {
            return APILib::ErrorReturn('SMS', '缺少簡訊內容', '', 422);
        }

        return $this->SMSService->Send($systemId, $systemName, $phone, $subject, $message);
    }

    //    public function SMSDeliveryStatus(Request $request): JsonResponse
    //    {
    //        $systemId   = $request->systemId    ?? '';
    //        $smsId      = $request->smsId       ?? '';
    //
    //        if($systemId == "")
    //        {
    //            return APILib::ErrorReturn($systemId, 30);
    //        }elseif($smsId == "")
    //        {
    //            return APILib::ErrorReturn($smsId, 666);
    //        }
    //
    //        return $this->SMSService->SMSDeliveryStatus($systemId, $smsId);
    //    }

    //    // 簡訊狀態回補排程
    //    public function UpdateSMSDeliveryStatus(): JsonResponse
    //    {
    //        return $this->SMSService->UpdateSMSDeliveryStatus();
    //    }
    //
    //    public function UpdateSMSFailStatus(): JsonResponse
    //    {
    //        return $this->SMSService->UpdateSMSFailStatus();
    //    }
}
