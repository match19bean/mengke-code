<?php
namespace App\Services;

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

    public function __construct()
    {
        $this->source               = 'AuthService';
        $this->userRepository       = new UserRepository();
        $this->socialMapRepository  = new SocialMapRepository();
    }

    public function register(array $data): array
    {
        $user = $this->userRepository->create([
            'ulid'          => (string)Str::ulid(),
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password'      => isset($data['password']) ? Hash::make($data['password']) : null,
            'company_id'    => 0,
            'created_by'    => 0
        ]);

        // 發放 Token
        $token = $user->createToken('auth_token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function socialRegister(array $data): array
    {
        $user = $this->userRepository->create([
            'ulid'          => (string)Str::ulid(),
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password'      => isset($data['password']) ? Hash::make($data['password']) : null,
            'company_id'    => 0,
            'created_by'    => 0
        ]);

        // 註冊時同步綁定第三方帳號
        if (! empty($data['provider']))
        {
            $this->socialMapRepository->createForUser($user, [
                'provider'         => $data['provider'],
                'provider_user_id' => $data['provider_user_id'],
                'access_token'     => $data['access_token']  ?? null,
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
        $user   = $this->userRepository->findByEmail($email);

        if (! $user || ! Hash::check($password, $user->password))
        {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: 'Email 或密碼錯誤'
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

        if (! $socialAccount)
        {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: '找不到對應的第三方帳號，請先註冊'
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
