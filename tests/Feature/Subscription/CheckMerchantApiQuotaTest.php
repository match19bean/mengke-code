<?php

use App\Enums\BillingCycle;
use App\Http\Middleware\CheckMerchantApiQuota;
use App\Models\Merchant;
use App\Models\MerchantSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    $this->merchant = Merchant::factory()->create();
    $this->plan = SubscriptionPlan::factory()->starter()->create();
    $this->middleware = new CheckMerchantApiQuota();
});

it('returns 403 when merchant has no active subscription', function () {
    $request = Request::create('/test', 'POST');
    $request->attributes->set('widget_merchant', $this->merchant);

    $response = $this->middleware->handle($request, fn () => response('ok'));

    expect($response->getStatusCode())->toBe(403);
    expect($response->getData(true)['error'])->toBe('no_active_subscription');
});

it('passes when merchant has active subscription within quota', function () {
    MerchantSubscription::factory()->active()->create([
        'merchant_id'          => $this->merchant->id,
        'subscription_plan_id' => $this->plan->id,
        'billing_cycle'        => BillingCycle::Monthly,
    ]);

    $key = "merchant:{$this->merchant->id}:api_calls:" . now()->format('Y-m');
    Redis::del($key);

    $request = Request::create('/test', 'POST');
    $request->attributes->set('widget_merchant', $this->merchant);

    $response = $this->middleware->handle($request, fn () => response('ok'));

    expect($response->getStatusCode())->toBe(200);
    expect((int) Redis::get($key))->toBe(1);

    Redis::del($key);
});

it('returns 429 when quota is exceeded', function () {
    MerchantSubscription::factory()->active()->create([
        'merchant_id'          => $this->merchant->id,
        'subscription_plan_id' => $this->plan->id,
        'billing_cycle'        => BillingCycle::Monthly,
    ]);

    $key = "merchant:{$this->merchant->id}:api_calls:" . now()->format('Y-m');
    Redis::set($key, $this->plan->monthly_api_limit);

    $request = Request::create('/test', 'POST');
    $request->attributes->set('widget_merchant', $this->merchant);

    $response = $this->middleware->handle($request, fn () => response('ok'));

    expect($response->getStatusCode())->toBe(429);
    expect($response->getData(true)['error'])->toBe('quota_exceeded');

    Redis::del($key);
});

it('passes through when no merchant is set', function () {
    $request = Request::create('/test', 'POST');

    $response = $this->middleware->handle($request, fn () => response('ok'));

    expect($response->getStatusCode())->toBe(200);
});
