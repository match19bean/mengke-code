<?php

namespace App\Services;

use App\Enums\VerificationTypeEnum;
use App\Libraries\APILib;
use App\Models\User;
use App\Repositories\SocialMapRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    private string $source;
    private UserRepository $userRepository;
    private SocialMapRepository $socialMapRepository;
    private VerificationService $verificationService;

    public function __construct()
    {
        $this->source = 'AuthService';
        $this->userRepository = new UserRepository();
        $this->socialMapRepository = new SocialMapRepository();
        $this->verificationService = new VerificationService();
    }

    public function register(array $data): array
    {
        $user = $this->userRepository->create([
            'ulid'       => (string) Str::ulid(),
            'name'       => $data['name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'],
            'password'   => isset($data['password']) ? Hash::make($data['password']) : null,
            'company_id' => 0,
            'created_by' => 0,
        ]);

        // 發出簡訊與 Email 驗證碼，不發 token
        $this->verificationService->issue(VerificationTypeEnum::Sms->value, $user->phone);
        $this->verificationService->issue(VerificationTypeEnum::Email->value, $user->email);

        return [
            'user_id' => $user->id,
            'message' => '驗證碼已寄出，請完成手機與 Email 驗證',
        ];
    }

    public function socialRegister(array $data): array
    {
        $user = $this->userRepository->create([
            'ulid'       => (string)Str::ulid(),
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => isset($data['password']) ? Hash::make($data['password']) : null,
            'company_id' => 0,
            'created_by' => 0
        ]);

        // 註冊時同步綁定第三方帳號
        if (! empty($data['provider'])) {
            $this->socialMapRepository->createForUser($user, [
                'provider'         => $data['provider'],
                'provider_user_id' => $data['provider_user_id'],
                'access_token'     => $data['access_token'] ?? null,
                'refresh_token'    => $data['refresh_token'] ?? null,
            ]);
        }

        // 發放 Token
        $token = $user->createToken('auth_token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function login(array $data): array
    {
        // 第三方登入
        if (! empty($data['provider'])) {
            return $this->loginWithProvider($data['provider'], $data['provider_user_id']);
        }

        // email + password
        return $this->loginWithEmail($data['email'], $data['password']);
    }

    private function loginWithEmail(string $email, string $password): array
    {
        $user = $this->userRepository->findByEmail($email);

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: 'Email 或密碼錯誤',
                    httpCode: 401
                )
            );
        }

        // 帳號尚未完成雙重驗證時擋下登入
        // TODO::待簡訊服務商申辦完後, 可進行簡訊驗證後開啟判斷
        // if (is_null($user->phone_verified_at) || is_null($user->email_verified_at))
        if (is_null($user->email_verified_at)) {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: '帳號尚未完成驗證，請先完成手機與 Email 驗證',
                    httpCode: 403
                )
            );
        }

        return [
            'user'  => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }

    private function loginWithProvider(string $provider, string $providerUserId): array
    {
        $socialAccount = $this->socialMapRepository->findByProvider($provider, $providerUserId);

        if (! $socialAccount) {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: '找不到對應的第三方帳號，請先註冊',
                    httpCode: 401
                )
            );
        }

        $user = $socialAccount->user;

        return [
            'user'  => $user,
            'token' => $user->createToken("{$provider}_token")->plainTextToken,
        ];
    }

    public function logout(User $user): void
    {
        // 只登出當前 token
        $user->currentAccessToken()->delete();
    }
}
