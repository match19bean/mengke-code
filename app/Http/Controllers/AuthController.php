<?php

namespace App\Http\Controllers;

use App\Enums\VerificationTypeEnum;
use App\Http\Requests\Auth\FrontendLoginRequest;
use App\Http\Requests\Auth\FrontendRegisterRequest;
use App\Http\Requests\Auth\FrontendSocialRegisterRequest;
use App\Http\Requests\Auth\ResendCodeRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Requests\Auth\VerifySmsRequest;
use App\Libraries\APILib;
use App\Services\AuthService;
use App\Services\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    private AuthService $authService;
    private VerificationService $verificationService;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(Request $request)
    {
        $this->authService = new AuthService();
        $this->verificationService = new VerificationService();
    }

    public function register(FrontendRegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return APILib::SuccessReturn($result);
    }

    public function socialRegister(FrontendSocialRegisterRequest $request): JsonResponse
    {
        $result = $this->authService->socialRegister($request->validated());

        return APILib::SuccessReturn($result);
    }

    /**
     * Login Function
     * @return JsonResponse 回傳參數
     */
    public function login(FrontendLoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            // 讓 HttpResponseException（含 403 未驗證）直接拋出，不包成 401
            throw $e;
        } catch (\Exception $e) {
            return APILib::ErrorReturn('Login', $e->getMessage(), '', 401);
        }

        return APILib::SuccessReturn($result);
    }

    public function verifySms(VerifySmsRequest $request): JsonResponse
    {
        $this->verificationService->verify(
            VerificationTypeEnum::Sms->value,
            $request->validated('phone'),
            $request->validated('code')
        );

        return APILib::SuccessReturn(['message' => '手機驗證成功']);
    }

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $this->verificationService->verify(
            VerificationTypeEnum::Email->value,
            $request->validated('email'),
            $request->validated('code')
        );

        return APILib::SuccessReturn(['message' => 'Email 驗證成功']);
    }

    public function resend(ResendCodeRequest $request): JsonResponse
    {
        $this->verificationService->issue(
            $request->validated('type'),
            $request->validated('identifier')
        );

        return APILib::SuccessReturn(['message' => '驗證碼已重新發送']);
    }
}
