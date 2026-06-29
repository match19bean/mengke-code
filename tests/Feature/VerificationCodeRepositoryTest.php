<?php

use App\Models\VerificationCode;
use App\Repositories\VerificationCodeRepository;

beforeEach(function () {
    $this->repo = new VerificationCodeRepository();
});

it('latestUnverified 取最新一筆未驗證碼', function () {
    VerificationCode::create(['type' => 'sms', 'identifier' => '0912345678', 'code' => '111111', 'expires_at' => now()->addMinutes(10)]);
    $newer = VerificationCode::create(['type' => 'sms', 'identifier' => '0912345678', 'code' => '222222', 'expires_at' => now()->addMinutes(10)]);

    expect($this->repo->latestUnverified('sms', '0912345678')->id)->toBe($newer->id);
});

it('latestUnverified 略過已驗證碼', function () {
    VerificationCode::create(['type' => 'email', 'identifier' => 'a@b.com', 'code' => '111111', 'expires_at' => now()->addMinutes(10), 'verified_at' => now()]);

    expect($this->repo->latestUnverified('email', 'a@b.com'))->toBeNull();
});

it('invalidateActive 讓未驗證碼立即過期', function () {
    $code = VerificationCode::create(['type' => 'sms', 'identifier' => '0912345678', 'code' => '111111', 'expires_at' => now()->addMinutes(10)]);

    $this->repo->invalidateActive('sms', '0912345678');

    expect($code->fresh()->expires_at->isPast())->toBeTrue();
});
