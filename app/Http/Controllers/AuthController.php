<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\FrontendLoginRequest;
use App\Http\Requests\Auth\FrontendRegisterRequest;
use App\Http\Requests\Auth\FrontendSocialRegisterRequest;
use App\Libraries\APILib;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\ConnectionException;

class AuthController extends Controller
{
    private AuthService $authService;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(Request $request)
    {
        $this->authService  = new AuthService();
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
     *
     * @throws ConnectionException
     */
    public function login(FrontendLoginRequest $request): JsonResponse
    {
        try
        {
            $result = $this->authService->login($request->validated());
        } catch (\Exception $e) {
            return APILib::ErrorReturn('Login', $e->getMessage(), '', 401);
        }

        return APILib::SuccessReturn($result);
    }
}
