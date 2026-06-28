<?php

use App\Enums\VerificationTypeEnum;
use App\Models\User;
use App\Models\VerificationCode;

it('users 表可寫入 phone 與 phone_verified_at', function () {
    $user = User::factory()->create([
        'phone'             => '0912345678',
        'phone_verified_at' => now(),
    ]);

    expect($user->fresh()->phone)->toBe('0912345678')
        ->and($user->fresh()->phone_verified_at)->not->toBeNull();
});

it('verification_codes 可建立並正確 cast 時間欄位', function () {
    $record = VerificationCode::create([
        'type'       => VerificationTypeEnum::Sms->value,
        'identifier' => '0912345678',
        'code'       => '123456',
        'expires_at' => now()->addMinutes(10),
    ]);

    expect($record->expires_at)->toBeInstanceOf(\Illuminate\Support\Carbon::class)
        ->and($record->attempts)->toBe(0)
        ->and($record->verified_at)->toBeNull();
});
