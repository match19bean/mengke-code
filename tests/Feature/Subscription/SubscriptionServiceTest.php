<?php

use App\Enums\BillingCycle;
use App\Enums\MerchantStatus;
use App\Enums\PaymentStatusEnum;
use App\Enums\SubscriptionStatus;
use App\Models\Merchant;
use App\Models\MerchantSubscription;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPlan;
use App\Services\Subscriptions\SubscriptionService;

beforeEach(function () {
    $this->service = new SubscriptionService();
    $this->merchant = Merchant::factory()->create(['product_limit' => 0]);
    $this->plan = SubscriptionPlan::factory()->starter()->create();
});

describe('subscribe', function () {
    it('creates a pending subscription and order', function () {
        $order = $this->service->subscribe($this->merchant, $this->plan, BillingCycle::Monthly);

        expect($order)->toBeInstanceOf(SubscriptionOrder::class);
        expect($order->amount)->toBe($this->plan->monthly_price);
        expect($order->payment_status)->toBe(PaymentStatusEnum::PENDING);
        expect($order->billing_cycle)->toBe(BillingCycle::Monthly);

        $subscription = $order->subscription;
        expect($subscription->status)->toBe(SubscriptionStatus::Pending);
        expect($subscription->billing_cycle)->toBe(BillingCycle::Monthly);
    });

    it('uses yearly price for yearly billing cycle', function () {
        $order = $this->service->subscribe($this->merchant, $this->plan, BillingCycle::Yearly);

        expect($order->amount)->toBe($this->plan->yearly_price);
        expect($order->billing_cycle)->toBe(BillingCycle::Yearly);
    });
});

describe('activateSubscription', function () {
    it('activates subscription and updates merchant on payment success', function () {
        $order = $this->service->subscribe($this->merchant, $this->plan, BillingCycle::Monthly);

        $this->service->activateSubscription($order->number, now());

        $order->refresh();
        expect($order->payment_status)->toBe(PaymentStatusEnum::COMPLETE);
        expect($order->payment_time)->not->toBeNull();

        $subscription = $order->subscription->fresh();
        expect($subscription->status)->toBe(SubscriptionStatus::Active);

        $this->merchant->refresh();
        expect($this->merchant->product_limit)->toBe($this->plan->product_limit);
    });

    it('activates pending merchant status', function () {
        $this->merchant->update(['status' => MerchantStatus::Pending]);
        $order = $this->service->subscribe($this->merchant, $this->plan, BillingCycle::Monthly);

        $this->service->activateSubscription($order->number, now());

        $this->merchant->refresh();
        expect($this->merchant->status)->toBe(MerchantStatus::Active);
    });
});

describe('grantSubscription', function () {
    it('creates an active subscription directly', function () {
        $subscription = $this->service->grantSubscription($this->merchant, $this->plan, BillingCycle::Monthly);

        expect($subscription)->toBeInstanceOf(MerchantSubscription::class);
        expect($subscription->status)->toBe(SubscriptionStatus::Active);
        expect($subscription->price)->toBe($this->plan->monthly_price);

        $this->merchant->refresh();
        expect($this->merchant->product_limit)->toBe($this->plan->product_limit);
    });

    it('activates pending merchant', function () {
        $this->merchant->update(['status' => MerchantStatus::Pending]);

        $this->service->grantSubscription($this->merchant, $this->plan, BillingCycle::Yearly);

        $this->merchant->refresh();
        expect($this->merchant->status)->toBe(MerchantStatus::Active);
    });
});

describe('cancelSubscription', function () {
    it('cancels an active subscription', function () {
        $subscription = $this->service->grantSubscription($this->merchant, $this->plan, BillingCycle::Monthly);

        $this->service->cancelSubscription($subscription);

        $subscription->refresh();
        expect($subscription->status)->toBe(SubscriptionStatus::Cancelled);
        expect($subscription->cancelled_at)->not->toBeNull();
    });
});

describe('expireSubscriptions', function () {
    it('expires subscriptions past their expiry date', function () {
        $subscription = MerchantSubscription::factory()->active()->create([
            'merchant_id'          => $this->merchant->id,
            'subscription_plan_id' => $this->plan->id,
            'expires_at'           => now()->subDay(),
        ]);

        $this->merchant->update(['product_limit' => $this->plan->product_limit]);

        $count = $this->service->expireSubscriptions();

        expect($count)->toBe(1);

        $subscription->refresh();
        expect($subscription->status)->toBe(SubscriptionStatus::Expired);

        $this->merchant->refresh();
        expect($this->merchant->product_limit)->toBe(0);
    });

    it('does not expire future subscriptions', function () {
        MerchantSubscription::factory()->active()->create([
            'merchant_id'          => $this->merchant->id,
            'subscription_plan_id' => $this->plan->id,
            'expires_at'           => now()->addMonth(),
        ]);

        $count = $this->service->expireSubscriptions();

        expect($count)->toBe(0);
    });
});
