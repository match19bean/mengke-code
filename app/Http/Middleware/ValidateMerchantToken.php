<?php

namespace App\Http\Middleware;

use App\Enums\MerchantStatus;
use App\Models\Merchant;
use App\Services\MerchantJwtService;
use Closure;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateMerchantToken
{
    public function __construct(private MerchantJwtService $jwtService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return $this->unauthorized('Missing authorization token.');
        }

        try {
            $claims = $this->jwtService->decode($token);
        } catch (ExpiredException) {
            return $this->unauthorized('Token has expired.', 'token_expired');
        } catch (SignatureInvalidException) {
            return $this->unauthorized('Invalid token signature.', 'invalid_signature');
        } catch (\Throwable) {
            return $this->unauthorized('Invalid token.', 'invalid_token');
        }

        $merchant = Merchant::query()->find($claims['merchant_id']);

        if (! $merchant instanceof Merchant) {
            return $this->unauthorized('Merchant not found or inactive.');
        }

        $merchantStatus = (string) $merchant->getRawOriginal('status');

        if ($merchantStatus !== MerchantStatus::Active->value) {
            return $this->unauthorized('Merchant not found or inactive.');
        }

        $request->attributes->set('widget_merchant', $merchant);
        $request->attributes->set('widget_merchant_id', $claims['merchant_id']);
        $request->attributes->set('widget_api_key_id', $claims['api_key_id']);
        $request->attributes->set('widget_token_type', $claims['token_type']);
        $request->attributes->set('widget_token_scopes', $claims['scopes']);

        return $next($request);
    }

    private function unauthorized(string $message, string $error = 'unauthorized'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error'   => $error,
            'message' => $message,
        ], 401);
    }
}
