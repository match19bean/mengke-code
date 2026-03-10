<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Models\SubscriptionPlan;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

class CheckMerchantApiQuota
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Merchant|null $merchant */
        $merchant = $request->attributes->get('widget_merchant');

        if (! $merchant) {
            return $next($request);
        }

        $activeSubscription = $merchant->activeSubscription;

        if (! $activeSubscription) {
            return $this->noSubscription();
        }

        $plan = $activeSubscription->plan;
        if (! $plan instanceof SubscriptionPlan) {
            return $this->noSubscription();
        }

        $limit = $plan->monthly_api_limit;
        $key = "merchant:{$merchant->id}:api_calls:" . now()->format('Y-m');

        $used = (int) Redis::get($key);

        if ($used >= $limit) {
            return $this->quotaExceeded($limit, $used);
        }

        Redis::incr($key);

        if ($used === 0) {
            Redis::expire($key, 35 * 86400);
        }

        return $next($request);
    }

    private function noSubscription(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error'   => 'no_active_subscription',
            'message' => 'No active subscription. Please subscribe to use this service.',
        ], 403);
    }

    private function quotaExceeded(int $limit, int $used): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error'   => 'quota_exceeded',
            'message' => 'Monthly API quota exceeded.',
            'limit'   => $limit,
            'used'    => $used,
        ], 429);
    }
}
