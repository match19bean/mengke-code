<?php

use App\Enums\VerificationTypeEnum;
use App\Mail\OtpCodeMail;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\VerificationService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    // SMSService 會打 config('sms.url')；測試固定一個假網域並 fake Mitake 成功回應
    config(['sms.url' => 'https://sms.test', 'sms.account' => 'acc', 'sms.password' => 'pw']);
    Http::fake(['sms.test/*' => Http::response("[1]\nmsgid=#000000013\nstatuscode=1\nAccountPoint=126")]);
    Mail::fake();

    $this->service = new VerificationService();
});

it('issue sms 會產生 6 碼並呼叫簡訊發送', function () {
    $this->service->issue(VerificationTypeEnum::Sms->value, '0912345678');

    $code = VerificationCode::where('type', 'sms')->where('identifier', '0912345678')->latest('id')->first();
    expect($code)->not->toBeNull()
        ->and($code->code)->toMatch('/^\d{6}$/');
    Http::assertSent(fn ($request) => str_contains($request->url(), '/api/mtk/SmSend'));
});

it('issue email 會寄出 OtpCodeMail', function () {
    $this->service->issue(VerificationTypeEnum::Email->value, 'user@example.com');

    Mail::assertSent(OtpCodeMail::class);
    expect(VerificationCode::where('type', 'email')->where('identifier', 'user@example.com')->exists())->toBeTrue();
});

it('60 秒內重複 issue 會被冷卻擋下', function () {
    $this->service->issue(VerificationTypeEnum::Sms->value, '0912345678');

    expect(fn () => $this->service->issue(VerificationTypeEnum::Sms->value, '0912345678'))
        ->toThrow(HttpResponseException::class);
});

it('verify 正確碼會回寫 user phone_verified_at', function () {
    $user = User::factory()->create(['phone' => '0912345678', 'phone_verified_at' => null]);
    $this->service->issue(VerificationTypeEnum::Sms->value, '0912345678');
    $code = VerificationCode::where('identifier', '0912345678')->latest('id')->first()->code;

    $this->service->verify(VerificationTypeEnum::Sms->value, '0912345678', $code);

    expect($user->fresh()->phone_verified_at)->not->toBeNull();
});

it('verify 錯誤碼會累加 attempts 並丟例外', function () {
    $this->service->issue(VerificationTypeEnum::Sms->value, '0912345678');

    expect(fn () => $this->service->verify(VerificationTypeEnum::Sms->value, '0912345678', '000000'))
        ->toThrow(HttpResponseException::class);

    expect(VerificationCode::where('identifier', '0912345678')->latest('id')->first()->attempts)->toBe(1);
});

it('verify 過期碼會丟例外', function () {
    VerificationCode::create([
        'type'       => 'sms', 'identifier' => '0912345678', 'code' => '123456',
        'expires_at' => now()->subMinute(),
    ]);

    expect(fn () => $this->service->verify(VerificationTypeEnum::Sms->value, '0912345678', '123456'))
        ->toThrow(HttpResponseException::class);
});
