<?php

namespace App\Services;

use App\Libraries\APILib;
use App\Notifications\GoogleChatNotification;
use App\Repositories\SMSBlackListRepository;
use App\Repositories\SMSSendRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

class SMSService
{
    private SMSSendRepository $SMSSendRepository;
    private SMSBlackListRepository $BlackListRepository;

    public function __construct()
    {
        $this->SMSSendRepository = new SMSSendRepository();
        $this->BlackListRepository = new SMSBlackListRepository();
    }

    public function Send($systemId, $systemName, $phone, $subject, $message): JsonResponse
    {
        // 黑名單檢查（僅以台灣手機號碼比對）
        $isBlackList = $this->BlackListRepository->SelectByPhone($phone);

        if ($isBlackList) {
            return APILib::ErrorReturn('SMS', '此號碼已被列入黑名單', '', 403);
        }

        // 點數餘額不足通知
        $smsTotalPointsLimit = config('sms.points_warning');

        // url
        $url = config('sms.url') . '/api/mtk/SmSend?CharsetURL=UTF8';

        // Post SMS Parameter
        $data = [
            'username'     => config('sms.account'),
            'password'     => config('sms.password'),
            'dstaddr'      => $phone,
            'smbody'       => $message,
            'destname'     => $systemName,
            'smsPointFlag' => 1,
        ];

        // DB
        $request_json = json_encode(
            Arr::except($data, ['username', 'password']),
            JSON_UNESCAPED_UNICODE
        );

        $sendData = [
            'system_id'    => $systemId,
            'system_name'  => $systemName,
            'phone'        => $phone,
            'subject'      => $subject,
            'content'      => $message,
            'request_json' => (string) $request_json
        ];

        // 建立 SMS DB 資料
        $sendRecord = $this->SMSSendRepository->create($sendData);

        // 發送 Post 請求
        $response = Http::asForm()->post($url, $data);
        $responseArr = self::ParseMitakeSendResponse($response);
        $smsStatus = $responseArr['status'] ?? false;
        $smsHttpCode = $responseArr['httpCode'] ?? 500;
        $smsData = $responseArr['data'] ?? [];

        // 先儲存 Response Json
        $sendRecord->response_json = json_encode($smsData);
        $sendRecord->save();
        $sendRecord->refresh();

        // 是否有成功發送
        if ($smsStatus) {
            $smsTotalPoints = $smsData['AccountPoint'] ?? 0;

            // 更新 DB
            $sendRecord->sms_id = $smsData['msgid'] ?? '';
            $sendRecord->response_json = json_encode($smsData);
            $sendRecord->cost = $smsData['smsPoint'] ?? 0;
            $sendRecord->status = $smsData['statuscode'] ?? '';
            $sendRecord->save();

            // 點數餘額不足發送通知
            if ($smsTotalPoints < $smsTotalPointsLimit && $smsTotalPoints % 100 === 0) {
                $this->SMSPointsNotification($smsTotalPoints);
            }

            $smsResponseData[] = $smsData;

            return APILib::SuccessReturn([
                'systemId'   => $systemId,
                'systemName' => $systemName,
                'smsId'      => $smsData['msgid'] ?? '',
                'response'   => $smsResponseData,
            ]);
        } else {

            $smsStatusCode = $smsData['statuscode'] ?? '';

            if ($smsStatusCode != '') {
                $sendRecord->status = $smsStatusCode;
                $sendRecord->response_json = json_encode($smsData);
                $sendRecord->save();
            }

            return APILib::ErrorReturn('SMS', '簡訊發送失敗', (string) $smsStatusCode, $smsHttpCode);
        }
    }

    //    public function SMSDeliveryStatus($systemId, $smsId): JsonResponse
    //    {
    //        // DB Data
    //        $sendRecord  = $this->SMSSendRepository->SelectBySMSId($smsId);
    //
    //        if($sendRecord)
    //        {
    //            // Default Url
    //            $url = env('SMS_URL') . '/api/mtk/SmQuery';
    //
    //            // Post SMS Parameter
    //            $data       = [
    //                'username'  => env('SMS_ACC', ''),
    //                'password'  => env('SMS_MIMA', ''),
    //                'msgid'     => $smsId,
    //            ];
    //
    //            // 發送 Post 請求
    //            $response       = Http::asForm()->post($url, $data);
    //            $responseArr    = self::ParseMitakeQueryResponse($response);
    //            $smsStatus      = $responseArr['status']    ?? false;
    //            $smsHttpCode    = $responseArr['httpCode']  ?? 500;
    //            $smsData        = $responseArr['data']      ?? [];
    //
    //            if($smsStatus)
    //            {
    //                $statustime = $smsData['statustime'] ?? '';
    //                $sendTime   = null;
    //
    //                if(strlen($statustime) === 14)
    //                {
    //                    $dt       = \DateTime::createFromFormat('YmdHis', $statustime);
    //                    $sendTime = $dt ? $dt->format('Y-m-d H:i:s') : null;
    //                }
    //
    //                // 更新 Record
    //                $sendRecord->status                 = $smsData['statuscode']    ?? '';
    //                $sendRecord->send_time              = $sendTime;
    //                $sendRecord->get_delivery_status    = 1;
    //                $sendRecord->save();
    //
    //                return APILib::SuccessReturn($systemId, '', $sendRecord->id);
    //            }else{
    //                $message    = $smsData['message']   ?? '';
    //
    //                return APILib::ErrorReturn($systemId, 99, $message, $smsHttpCode);
    //            }
    //        }else{
    //            return APILib::ErrorReturn($systemId, 92);
    //        }
    //    }

    //    public function UpdateSMSDeliveryStatus(): JsonResponse
    //    {
    //        // 日期處理
    //        $date   = date("Y-m-d H:i:s"); //當前時間減 24 H
    //
    //        // 未回補總數查詢
    //        $totalCount = $this->SMSSendRepository->SelectGetDeliveryStatusCount($date);
    //
    //        if($totalCount > 0)
    //        {
    //            // 每次迴圈 Update 筆數
    //            $limit  = 100;
    //
    //            // 100 次 API，需跑幾次
    //            $for_num = ceil($totalCount/$limit);
    //
    //            // 迴圈設定
    //            for($i  = 0; $i < $for_num; $i++)
    //            {
    //                $sqlData    = $this->SMSSendRepository->SelectByGetDeliveryStatus($date, $limit);
    //
    //                // 取出未處理 SMS ID
    //                foreach ($sqlData as $value)
    //                {
    //                    // 需查詢的 SMS ID
    //                    $system = $value->system_name;
    //                    $smsID  = $value->sms_id;
    //
    //                    // 執行查詢
    //                    self::SMSDeliveryStatus($system, $smsID);
    //                }
    //
    //                sleep(1);
    //            }
    //
    //            return APILib::SuccessReturn('', '', '');
    //        }else{
    //            return APILib::ErrorReturn('',92, '', 404);
    //        }
    //    }

    // Fail 狀態單獨查詢回補
    //    public function UpdateSMSFailStatus(): JsonResponse
    //    {
    //        // 日期處理
    //        $date   = date("Y-m-d H:i:s", strtotime("-48 hour")); //當前時間減 24 H
    //
    //        // 回補失敗總數查詢
    //        $totalCount = $this->SMSSendRepository->SelectGetFailStatusCount($date);
    //
    //        if($totalCount > 0)
    //        {
    //            // 每次迴圈 Update 筆數
    //            $limit      = 1000;
    //
    //            // 除與 limit 數量須跑幾次
    //            $for_num    = ceil($totalCount/$limit);
    //
    //            // 迴圈設定
    //            for($i = 0; $i < $for_num; $i++) {
    //
    //                $sqlData    = $this->SMSSendRepository->SelectGetFailStatus($date, $limit);
    //                $smsIDs     = [];
    //                $smsArray   = [];
    //
    //                // 迴圈撈取狀態
    //                foreach ($sqlData as $value) {
    //                    // Default Url
    //                    $url = env('SMS_URL') . '/api/mtk/SmQuery';
    //
    //                    // parameters
    //                    $smsID      = $value->sms_id;
    //                    $status     = $value->status;
    //                    $smsIDs[]   = $smsID;
    //                    $data       = 'username=' . env('SMS_ACC');
    //                    $data       .= '&password=' . env('SMS_MIMA');
    //                    $data       .= '&msgid=' . $smsID;
    //
    //                    // Call API
    //                    $response       = APILib::PostAPIFormUrlEncode($url, $data);
    //                    $responseArray  = explode("\r\n", $response);
    //
    //                    if (is_array($responseArray)) {
    //                        if (str_contains($responseArray[0], 'statuscode=') !== false) {
    //                            $status = $responseArray[0];
    //                        }
    //                    }
    //
    //                    $smsArray[] = [
    //                        'id'        => $value->id,
    //                        'smsID'     => $smsID,
    //                        'status'    => $status
    //                    ];
    //                }
    //
    //                // 組成 Update SQL
    //                $statusSQL      = '';
    //                $getDeliverySQL = '';
    //
    //                foreach ($smsArray as $value) {
    //                    $statusSQL      .= sprintf("WHEN id = '%s' and sms_id = '%s' THEN '%s' ", $value['id'], $value['smsID'], $value['status']);
    //                    $getDeliverySQL .= sprintf("WHEN id = '%s' and sms_id = '%s' THEN '%s' ", $value['id'], $value['smsID'], 2);
    //                }
    //
    //                $smsListSQL = implode("','", $smsIDs);
    //                $smsListSQL = "'" . $smsListSQL . "'";
    //
    //                $this->SMSSendRepository->MultipleUpdateFailStatus($statusSQL, $getDeliverySQL, $smsListSQL);
    //
    //                sleep(1);
    //            }
    //
    //            return APILib::SuccessReturn('', '', '');
    //        }else{
    //            return APILib::ErrorReturn('',92, '', 404);
    //        }
    //    }

    public function SMSPointsNotification($point): void
    {
        // SMS 點數不夠發送通知
        $smsMessage = 'SMS 點數剩餘 ' . $point . ' 點，請盡速儲值點數！';

        Notification::route('googleChat', 'h2u_sms_points')
            ->notify(new GoogleChatNotification($smsMessage));
    }

    /**
     * 解析 Mitake SmSend 純文字回應
     * 格式：[clientid]\nmsgid=#xxx\nstatuscode=1\nAccountPoint=126\nsmsPoint=1
     * 有 msgid 且 statuscode 為數字 → 成功
     */
    private function ParseMitakeSendResponse($response): array
    {
        if (!$response->successful()) {
            return [
                'status'   => false,
                'httpCode' => $response->status(),
                'data'     => []
            ];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($response->body()));
        $parsed = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || preg_match('/^\[.*\]$/', $line)) {
                continue;
            }

            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $parsed[trim($key)] = trim($value);
            }
        }

        $msgid = $parsed['msgid'] ?? '';
        $statuscode = $parsed['statuscode'] ?? '';
        $success = $msgid !== '' && is_numeric($statuscode);

        return [
            'status'   => $success,
            'httpCode' => $success ? 200 : 500,
            'data'     => $parsed
        ];
    }

    /**
     * 解析 Mitake SmQuery 純文字回應
     * 格式：msgid\tstatuscode\tstatustime（Tab 分隔，CR LF 換行）
     */
    private function ParseMitakeQueryResponse($response): array
    {
        if (!$response->successful()) {
            return [
                'status'   => false,
                'httpCode' => $response->status(),
                'data'     => []
            ];
        }

        $firstLine = explode("\r\n", trim($response->body()))[0] ?? '';
        $parts = explode("\t", $firstLine);

        if (count($parts) < 3) {
            return [
                'status'   => false,
                'httpCode' => 500,
                'data'     => ['message' => trim($firstLine)]
            ];
        }

        return [
            'status'   => true,
            'httpCode' => 200,
            'data'     => [
                'msgid'      => trim($parts[0]),
                'statuscode' => trim($parts[1]),
                'statustime' => trim($parts[2]),
            ]
        ];
    }
}
