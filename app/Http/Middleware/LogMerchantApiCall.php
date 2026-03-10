<?php

namespace App\Http\Middleware;

use App\Models\MerchantApiLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogMerchantApiCall
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $request->header('X-Request-ID');
        $resolvedRequestId = is_string($requestId) && $requestId !== ''
            ? $requestId
            : (string) Str::uuid();

        $request->attributes->set('widget_request_id', $resolvedRequestId);
        $request->attributes->set('widget_api_start_time', microtime(true));

        $response = $next($request);
        $response->headers->set('X-Request-ID', $resolvedRequestId);

        $this->recordLog($request, $response);

        return $response;
    }

    private function recordLog(Request $request, Response $response): void
    {
        $endpoint = $this->resolveEndpoint($request);

        if (in_array($endpoint, ['auth/token', 'auth/server-token'], true)) {
            return;
        }

        $merchantId = $request->attributes->get('widget_merchant_id');

        if ($merchantId === null) {
            return;
        }

        $apiKeyId = $request->attributes->get('widget_api_key_id');
        $requestId = $request->attributes->get('widget_request_id');

        MerchantApiLog::create([
            'merchant_id'         => $merchantId,
            'merchant_api_key_id' => $apiKeyId,
            'endpoint'            => $endpoint,
            'status_code'         => $response->getStatusCode(),
            'response_time_ms'    => $this->calculateResponseTime($request),
            'request_id'          => is_string($requestId) ? $requestId : null,
            'ip_address'          => $request->ip(),
            'created_at'          => now(),
        ]);
    }

    private function resolveEndpoint(Request $request): string
    {
        $path = Str::after($request->path(), 'api/widget/v1/');

        if (preg_match('#^products/[^/]+/embedding-status$#', $path) === 1) {
            return 'products/{id}/embedding-status';
        }

        return $path;
    }

    private function calculateResponseTime(Request $request): ?int
    {
        $startTime = $request->attributes->get('widget_api_start_time');

        if ($startTime === null) {
            return null;
        }

        return (int) round((microtime(true) - $startTime) * 1000);
    }
}
