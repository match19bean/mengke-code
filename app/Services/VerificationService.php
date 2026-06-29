<?php

namespace App\Services;

use App\Enums\VerificationTypeEnum;
use App\Libraries\APILib;
use App\Models\VerificationCode;
use App\Repositories\UserRepository;
use App\Repositories\VerificationCodeRepository;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;

class VerificationService
{
    private const COOLDOWN_SECONDS = 60;
    private const EXPIRES_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    private string $source;
    private VerificationCodeRepository $codeRepository;
    private UserRepository $userRepository;
    private SMSService $smsService;
    private MailOtpService $mailOtpService;

    public function __construct()
    {
        $this->source = 'VerificationService';
        $this->codeRepository = new VerificationCodeRepository();
        $this->userRepository = new UserRepository();
        $this->smsService = new SMSService();
        $this->mailOtpService = new MailOtpService();
    }

    /**
     * 產碼 → 作廢舊碼 → 存檔 → 依 type 寄送（60 秒冷卻）
     */
    public function issue(string $type, string $identifier): void
    {
        $this->assertNotInCooldown($type, $identifier);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // 作廢同 (type, identifier) 舊未驗證碼，再寫入新碼
        $this->codeRepository->invalidateActive($type, $identifier);
        $this->codeRepository->create([
            'type'       => $type,
            'identifier' => $identifier,
            'code'       => $code,
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
        ]);

        if ($type === VerificationTypeEnum::Sms->value) {
            // TODO::待 SMS 電信服務商申辦完畢後再開啟
            // $this->sendSms($identifier, $code);
        } else {
            $this->mailOtpService->send($identifier, $code);
        }
    }

    /**
     * 驗證成功回寫 users.phone_verified_at / email_verified_at；失敗丟 HttpResponseException
     */
    public function verify(string $type, string $identifier, string $code): void
    {
        $record = $this->codeRepository->latestUnverified($type, $identifier);

        if (! $record instanceof VerificationCode) {
            $this->fail('驗證碼不存在或已使用');
        }

        if ($record->expires_at->isPast()) {
            $this->fail('驗證碼已過期，請重新發送');
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $this->fail('錯誤次數過多，請重新發送');
        }

        if (! hash_equals($record->code, $code)) {
            $record->increment('attempts');
            $this->fail('驗證碼錯誤');
        }

        $record->forceFill(['verified_at' => now()])->save();
        $this->markUserVerified($type, $identifier);
    }

    /**
     * 60 秒冷卻檢查：若最新未驗證碼建立時間在冷卻期內則拒絕
     */
    private function assertNotInCooldown(string $type, string $identifier): void
    {
        $latest = $this->codeRepository->latestUnverified($type, $identifier);

        if ($latest && $latest->created_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
            $this->fail('發送過於頻繁，請稍候再試');
        }
    }

    /**
     * 發送簡訊驗證碼
     */
    private function sendSms(string $phone, string $code): void
    {
        $message = "您的驗證碼為 {$code}，" . self::EXPIRES_MINUTES . ' 分鐘內有效。';
        $response = $this->smsService->Send((string) Str::uuid(), 'register-otp', $phone, '驗證碼', $message);

        if ($response->getStatusCode() !== 200) {
            $this->fail('簡訊發送失敗，請稍後再試');
        }
    }

    /**
     * 驗證成功後回寫 user 對應驗證時間欄位
     */
    private function markUserVerified(string $type, string $identifier): void
    {
        if ($type === VerificationTypeEnum::Sms->value) {
            $user = $this->userRepository->findByPhone($identifier);
            $user?->forceFill(['phone_verified_at' => now()])->save();

            return;
        }

        $user = $this->userRepository->findByEmail($identifier);
        $user?->forceFill(['email_verified_at' => now()])->save();
    }

    /**
     * 丟出 422 HttpResponseException
     */
    private function fail(string $message): never
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(source: $this->source, message: $message, httpCode: 422)
        );
    }
}
