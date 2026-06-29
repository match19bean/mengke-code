<?php

use App\Enums\RolesEnum;
use App\Models\VerificationCode;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config(['sms.url' => 'https://sms.test', 'sms.account' => 'acc', 'sms.password' => 'pw']);
    Http::fake(['sms.test/*' => Http::response("[1]\nmsgid=#000000013\nstatuscode=1\nAccountPoint=126")]);
    Mail::fake();
    Role::findOrCreate(RolesEnum::MEMBER->value, 'web');
});

function registerPayload(array $override = []): array
{
    return array_merge([
        'name'                  => '王小明',
        'email'                 => 'ming@example.com',
        'phone'                 => '0912345678',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ], $override);
}

it('register 建立未驗證 user、寄出兩組 OTP、不回 token', function () {
    $this->postJson('/api/register', registerPayload())
        ->assertOk()
        ->assertJsonPath('message', 'success')
        ->assertJsonMissingPath('data.token');

    $this->assertDatabaseHas('users', ['email' => 'ming@example.com', 'phone' => '0912345678', 'phone_verified_at' => null]);
    expect(VerificationCode::where('type', 'sms')->where('identifier', '0912345678')->exists())->toBeTrue();
    expect(VerificationCode::where('type', 'email')->where('identifier', 'ming@example.com')->exists())->toBeTrue();
});

it('register 拒絕非台灣手機格式', function () {
    $this->postJson('/api/register', registerPayload(['phone' => '12345']))
        ->assertStatus(500)
        ->assertJsonPath('source', 'Frontend Normal Registration');
});

it('verify/sms 與 verify/email 通過後可登入取得 token', function () {
    $this->postJson('/api/register', registerPayload());

    $smsCode = VerificationCode::where('type', 'sms')->where('identifier', '0912345678')->latest('id')->first()->code;
    $emailCode = VerificationCode::where('type', 'email')->where('identifier', 'ming@example.com')->latest('id')->first()->code;

    $this->postJson('/api/verify/sms', ['phone' => '0912345678', 'code' => $smsCode])->assertOk();
    $this->postJson('/api/verify/email', ['email' => 'ming@example.com', 'code' => $emailCode])->assertOk();

    $this->postJson('/api/login', ['email' => 'ming@example.com', 'password' => 'password123'])
        ->assertOk()
        ->assertJsonStructure(['data' => ['user', 'token']]);
});

it('未完成驗證時登入被擋下（403）', function () {
    $this->postJson('/api/register', registerPayload());

    $this->postJson('/api/login', ['email' => 'ming@example.com', 'password' => 'password123'])
        ->assertStatus(403);
});

it('verify/resend 在冷卻內回 422', function () {
    $this->postJson('/api/register', registerPayload());

    $this->postJson('/api/verify/resend', ['type' => 'sms', 'identifier' => '0912345678'])
        ->assertStatus(422);
});

it('resend 拒絕與 type 不符的 identifier 格式', function () {
    // type=sms 但給非台灣手機格式 → failedValidation 走 APILib::ErrorReturn 預設 httpCode
    $this->postJson('/api/verify/resend', ['type' => 'sms', 'identifier' => 'not-a-phone'])
        ->assertStatus(500);

    // type=email 但給手機號碼（非 email 格式）→ 同上
    $this->postJson('/api/verify/resend', ['type' => 'email', 'identifier' => '0912345678'])
        ->assertStatus(500);
});

it('已驗證帳號用錯誤密碼登入回 401', function () {
    $this->postJson('/api/register', registerPayload());
    \App\Models\User::where('email', 'ming@example.com')->update([
        'phone_verified_at' => now(), 'email_verified_at' => now(),
    ]);

    $this->postJson('/api/login', ['email' => 'ming@example.com', 'password' => 'wrong-password'])
        ->assertStatus(401);
});
