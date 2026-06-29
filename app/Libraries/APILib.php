<?php
namespace App\Libraries;

use Browser;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Log;

class APILib
{
    /**
     * Post API Method
     * @param string $url Post 網址
     * @param string $payload Post 參數
     * @return string
     */
    public static function PostAPIFormUrlEncode(string $url = '', string $payload = ''): string
    {
        try {
            // 初始化 cURL
            $curl = curl_init();

            // 設定 curl 網址
            curl_setopt($curl, CURLOPT_URL, $url);

            // 設定 Header
            curl_setopt($curl, CURLOPT_HTTPHEADER,
              array("Content-type: application/x-www-form-urlencoded")
            );
            curl_setopt($curl, CURLOPT_POST, 1);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($curl, CURLOPT_HEADER,0);

            # Return response instead of printing.
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

            # Send request.
            $result = curl_exec($curl);
            curl_close($curl);

            return $result;
        }catch (\Exception $e){
            return self::CatchErrorReturn('PostAPI', $e->getMessage());
        }
    }

    /**
     * Post API Method
     * @param string $url Post 網址
     * @param string $method 發送 API 方式 (Post, patch, put, delete)
     * @param array $payload Post 參數
     * @return string
     */
    public static function SendAPI(string $url = '', string $method = '', array $payload = []): string
    {
        try {
            // 初始化 cURL
            $ch = curl_init();
            curl_setopt($ch,CURLOPT_URL, $url);
            curl_setopt($ch,CURLOPT_HTTPAUTH,CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));

            # Return response instead of printing.
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true );

            # Send request.
            $result = curl_exec($ch);
            curl_close($ch);

            return $result;
        }catch (\Exception $e){
            return self::CatchErrorReturn('PostAPI', $e->getMessage());
        }
    }

    public static function GetAPI(string $url = '', array $payload = [], $jwt = ''): bool|string|JsonResponse
    {
        try {
            $querystring = http_build_query($payload);
            $send_url = $url . $querystring;

            $ch = curl_init();

            // JWT Header
            if($jwt != "")
            {
              // Create Header
              $headerSetting      = [];
              $headerSetting[]    = 'Authorization: Bearer ' . $jwt;

              curl_setopt($ch, CURLOPT_HTTPHEADER, $headerSetting);
            }

            curl_setopt($ch, CURLOPT_URL, "$send_url");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            # Send request.
            $result = curl_exec($ch);
            curl_close($ch);

            return $result;
        }catch (\Exception $e){
            return self::CatchErrorReturn('GetAPI', $e->getMessage());
        }
    }

    /**
     * API 成功回傳 Json
     * @param array $data 要回傳的 Data
     * @return JsonResponse
     */
    public static function SuccessReturn(array $data = []): JsonResponse
    {
        $returnArray    = [
            'message'       => 'success'
        ];

        if($data != [])
        {
            $returnArray['data']        = $data;
        }

        return response()->json($returnArray)
            ->header('Content-Type', 'application/json');
    }

    /**
     * API 錯誤回傳 Json
     * @param string $source API 來源
     * @param string $message
     * @param string $systemMessage
     * @param int $httpCode
     * @return JsonResponse
     */
    public static function ErrorReturn(string $source, string $message, string $systemMessage = '', int $httpCode = 500): JsonResponse
    {
        $returnArray    = [
            'source'        => $source,
            'message'       => $message
        ];

        if($systemMessage != "")
        {
            $returnArray['otherMessage']    = $systemMessage;
        }

        $result = json_encode($returnArray);

        \Illuminate\Support\Facades\Log::error($result);

        return response()->json($returnArray, $httpCode)
            ->header('Content-Type', 'application/json');
    }

    /**
     * Try Catch 錯誤回傳
     * @param string $source 來自哪個 Table
     * @param string $errorMsg 錯誤訊息
     * @param int $statusCode 錯誤狀態碼
     * @return JsonResponse
     */
    public static function CatchErrorReturn(string $source, string $errorMsg, int $statusCode = 99): JsonResponse
    {
        $result = [
            'source'        => $source,
            'statusCode'    => $statusCode,
            'message'       => $errorMsg
        ];

        \Illuminate\Support\Facades\Log::error(json_encode($result));

        return response()->json($result, 500)
            ->header('Content-Type', 'application/json');
    }

    /**
     * 解密取得 Payload Data & 驗證 Signature
     * @param string $token JWT Token
     * @return string
     */
    public static function GetJWTPayload(string $token): string
    {
        $data       = explode('.', $token)     ?? [];
        $signature  = $data[2]                          ?? [];
        $payload    = isset($data[1])                   ?  self::base64url_decode($data[1]) : [];
        $checkJWT   = self::CheckJWT($payload);

        // 驗證 JWT 正確性
        if($checkJWT == $signature)
        {
            return $payload;
        }else{
            return self::ErrorReturn('GetJWTPayload', 'JWT Token is invalid');
        }
    }

    /**
     * 重組 Signature 以驗證 Payload 是否被更改過
     * @param string $payload JWT 攜帶的資料
     * @return string
     */
    public static function CheckJWT(string $payload): string
    {
        $jwt_header = json_encode([
            "alg" => "HS256",
            "typ" => "JWT"
        ]);
        $data       = self::base64url_encode($jwt_header) . '.' . self::base64url_encode($payload);

        return self::base64url_encode(hash_hmac('SHA256', $data, config('app.sso_key'), true));
    }

    /**
     * Base64 Url Encode 去除特殊符號
     * @param string $data 需 Encode 的資料
     * @return string
     */
    public static function base64url_encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 Url Decode 去除特殊符號
     * @param string $data 需 Decode 的資料
     * @return bool|string
     */
    public static function base64url_decode(string $data): bool|string
    {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }

    /**
     * 驗證手機號碼
     * @param string $phone 手機號碼
     * @return bool
     */
    public static function verityPhone(string $phone): bool
    {
        // ex.0912345678
        if(preg_match("/^09[0-9]{8}$/", $phone)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 驗證手機號碼
     * @param string $phone 手機號碼
     * @return bool
     */
    public static function VerityCountryCodePhone(string $phone): bool
    {
        // ex.0912345678
        if(preg_match("/^[+]8869[0-9]{8}$/", $phone)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 驗證傳入資料
     * @param array $data 待驗證資料
     * @param array $rules 驗證規則
     * @return mixed
     */
    public static function Validate(array $data, array $rules): mixed
    {
        // Status Code
        $status     = 0;

        // Error Message
        $message = [
          'additionalSampleQuantity.integer'                  => 10
        ];

        // Validator
        $validator  = Validator::make($data, $rules, $message);

        // Fails
        if ($validator->fails())
        {
            // Get error message
            $errorMsg       = $validator->errors();
            // Clean up array keys & keep Values
            $statusArray    = array_values($errorMsg->getMessages());
            // Get first error status
            $status         = $statusArray[0][0];
        }

        return $status;
    }

    /**
     * Service 內使用 Array 回傳
     * @param int $httpCode HTTP 狀態碼
     * @param int $statusCode 系統狀態碼
     * @param array $data 回傳資料
     * @param string $message 回傳訊息
     * @return array
     */
    public static function FunctionArrayReturn(int $httpCode, int $statusCode, array $data, string $message): array
    {
        return [
            'httpCode'      => $httpCode,
            'statusCode'    => $statusCode,
            'data'          => $data,
            'message'       => $message
        ];
    }

    /**
     * 取得使用者 IP
     * @return mixed
     */
    public static function GetUserIP(): mixed
    {
        if(!empty($_SERVER["HTTP_CLIENT_IP"])){
            $ip = $_SERVER["HTTP_CLIENT_IP"];
        }
        elseif(!empty($_SERVER["HTTP_X_FORWARDED_FOR"])){
            $ip = $_SERVER["HTTP_X_FORWARDED_FOR"];
        }
        elseif(!empty($_SERVER["REMOTE_ADDR"])){
            $ip = $_SERVER["REMOTE_ADDR"];
        }
        else{
            $ip = "";
        }

        return $ip;
    }

    public static function ValidateDateRange($startDate, $endDate): bool
    {
        // 驗證資料
        $payload        = [
            'startDate'         => $startDate,
            'endDate'           => $endDate,
        ];

        // 驗證規則
        $rules          = [
            'startDate'         => 'nullable|date',
            'endDate'           => 'nullable|date',
        ];

        if (self::Validate($payload, $rules) != 0) {
            return false;
        }

        if (empty($startDate) || empty($endDate)) {
            return true; // 如果任一日期為空，視為通過驗證
        }

        return strtotime($startDate) <= strtotime($endDate);
    }

    public static function PaginationArray($totalPage, $pageNumber, $pageSize): array
    {
        return [
            'totalPage'     => $totalPage   ?? 1,
            'pageNumber'    => $pageNumber  ?? 1,
            'pageSize'      => $pageSize    ?? 10,
        ];
    }

    // FormRequest 共用 Function - 抓出驗證錯誤
    public static function FormatError(\Illuminate\Contracts\Validation\Validator $validator): string
    {
        $message    = 99;
        $errors     = $validator->errors()->toArray();

        foreach ($errors as $value)
        {
            $message    = $value[0];

            if($message)
            {
                break;
            }
        }

        return $message;
    }
}
