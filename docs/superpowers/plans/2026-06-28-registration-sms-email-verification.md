# 註冊簡訊 + Email 雙重驗證 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 註冊時建立未驗證帳號並寄出手機 SMS OTP 與 Email OTP，兩者皆驗證後才可登入取得 Sanctum token。

**Architecture:** 新增單一 `verification_codes` 表保存兩種管道 OTP；`VerificationService` 編排「產碼→作廢舊碼→寄送→驗證→回寫 user 時間欄位」，SMS 復用既有 `SMSService::Send`（台灣專用），Email 走新增的 `MailOtpService`（Gmail SMTP）。API 接到既有 `AuthController` / `AuthService`，register 不再立即發 token、login 加未驗證擋下。

**Tech Stack:** Laravel 12、Sanctum、Pest 4、既有 `APILib` 回應格式、既有 Repository/Service pattern（`new XxxRepository()`，非 DI）、l5-swagger OpenAttribute 文件。

## Global Constraints

- 所有指令一律透過 `./vendor/bin/sail` 執行（本機 WSL 須包成 `wsl -d Ubuntu -e bash -c "cd /home/eric/cuteclass && ..."`）。
- 回應格式統一用 `APILib::SuccessReturn(array $data)`（輸出 `{message:'success', data:{...}}`）與 `APILib::ErrorReturn(string $source, string $message, string $systemMessage = '', int $httpCode = 500)`。
- FormRequest 驗證失敗一律 `failedValidation()` → `APILib::FormatError($validator)` + `throw new HttpResponseException(APILib::ErrorReturn(...))`，比照 `app/Http/Requests/Auth/FrontendRegisterRequest.php`。
- Repository：`extends Repository`、`use RepositoryTrait`、實作 `model(): string`，比照 `app/Repositories/UserRepository.php`。
- Service：建構式內 `new XxxRepository()`，含 `private string $source`，比照 `app/Services/AuthService.php`。
- 台灣手機格式 `09XXXXXXXX`，驗證用既有 `APILib::verityPhone()`（`/^09[0-9]{8}$/`）。
- 完成任一 PHP 變更後，最後執行 `./vendor/bin/sail bin pint --dirty --format agent` 修正格式。
- API 與 Swagger 文件**同一 commit**（見 spec 的 api-swagger-workflow）。
- 程式碼註解用繁體中文。
- OTP 固定 6 位數字、有效期 10 分鐘、錯誤上限 5 次、寄送冷卻 60 秒（DB 判斷）。

---

### Task 1: 資料表與 Enum（schema 基礎）

**Files:**
- Create: `app/Enums/VerificationTypeEnum.php`
- Create: `database/migrations/2026_06_28_160000_add_phone_to_users_table.php`
- Create: `database/migrations/2026_06_28_160100_create_verification_codes_table.php`
- Create: `app/Models/VerificationCode.php`
- Modify: `app/Models/User.php`（`casts()` 加 `phone_verified_at`）
- Test: `tests/Feature/VerificationSchemaTest.php`

**Interfaces:**
- Produces:
  - `VerificationTypeEnum::Sms`（value `'sms'`）、`VerificationTypeEnum::Email`（value `'email'`）
  - `users.phone`（nullable unique）、`users.phone_verified_at`（nullable timestamp）
  - `verification_codes`：`id, type, identifier, code, expires_at, verified_at, attempts, timestamps`
  - `App\Models\VerificationCode`（`$guarded=[]`，`expires_at`/`verified_at` cast datetime）

- [ ] **Step 1: 寫失敗測試**

`tests/Feature/VerificationSchemaTest.php`：

```php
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
```

- [ ] **Step 2: 跑測試確認失敗**

Run: `./vendor/bin/sail artisan test --filter=VerificationSchemaTest`
Expected: FAIL（`Class "App\Enums\VerificationTypeEnum" not found` 或無 `phone` 欄位）

- [ ] **Step 3: 建立 Enum**

`app/Enums/VerificationTypeEnum.php`：

```php
<?php

namespace App\Enums;

use App\Traits\EnumToArray;

enum VerificationTypeEnum: string
{
    use EnumToArray;

    case Sms = 'sms';
    case Email = 'email';
}
```

- [ ] **Step 4: 建立 users migration**

`database/migrations/2026_06_28_160000_add_phone_to_users_table.php`：

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // nullable + unique：既有資料無 phone，DB 不強制；required 由 FormRequest 把關
            $table->string('phone')->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'phone_verified_at']);
        });
    }
};
```

- [ ] **Step 5: 建立 verification_codes migration**

`database/migrations/2026_06_28_160100_create_verification_codes_table.php`：

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->string('type')->comment('驗證管道：sms / email');
            $table->string('identifier')->comment('手機號或 email（依 type）');
            $table->string('code', 6)->comment('6 位數字驗證碼');
            $table->timestamp('expires_at')->comment('過期時間');
            $table->timestamp('verified_at')->nullable()->comment('驗證成功時間');
            $table->unsignedTinyInteger('attempts')->default(0)->comment('錯誤嘗試次數');
            $table->timestamps();

            $table->index(['type', 'identifier']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_codes');
    }
};
```

- [ ] **Step 6: 建立 VerificationCode model**

`app/Models/VerificationCode.php`：

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationCode extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at'  => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
```

- [ ] **Step 7: User model 加 cast**

`app/Models/User.php` 的 `casts()` 方法，在 `email_verified_at` 下加一行：

```php
            'email_verified_at'                 => 'datetime',
            'phone_verified_at'                 => 'datetime',
            'password'                          => 'hashed',
```

- [ ] **Step 8: 跑 migration 並驗證測試通過**

Run: `./vendor/bin/sail artisan migrate && ./vendor/bin/sail artisan test --filter=VerificationSchemaTest`
Expected: 2 個 migration DONE、測試 PASS

> 注意：`UserFactory` 需能產生唯一 `phone`。若 factory 未定義 `phone`，nullable 不影響本測試（測試自帶 phone）。Task 5 的註冊測試會明確帶 phone。

- [ ] **Step 9: Pint 並 commit**

```bash
./vendor/bin/sail bin pint --dirty --format agent
git add app/Enums/VerificationTypeEnum.php database/migrations/2026_06_28_1600*_*.php database/migrations/2026_06_28_1601*_*.php app/Models/VerificationCode.php app/Models/User.php tests/Feature/VerificationSchemaTest.php
git commit -m "[新增] 驗證碼資料表、phone 欄位與 VerificationTypeEnum"
```

---

### Task 2: VerificationCodeRepository

**Files:**
- Create: `app/Repositories/VerificationCodeRepository.php`
- Modify: `app/Repositories/UserRepository.php`（加 `findByPhone`）
- Test: `tests/Feature/VerificationCodeRepositoryTest.php`

**Interfaces:**
- Consumes: `App\Models\VerificationCode`、`App\Models\User`
- Produces:
  - `VerificationCodeRepository::create(array $data): VerificationCode`
  - `VerificationCodeRepository::latestUnverified(string $type, string $identifier): ?VerificationCode`
  - `VerificationCodeRepository::invalidateActive(string $type, string $identifier): void`（把未驗證碼的 `expires_at` 設為現在）
  - `UserRepository::findByPhone(string $phone): ?User`

- [ ] **Step 1: 寫失敗測試**

`tests/Feature/VerificationCodeRepositoryTest.php`：

```php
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
```

- [ ] **Step 2: 跑測試確認失敗**

Run: `./vendor/bin/sail artisan test --filter=VerificationCodeRepositoryTest`
Expected: FAIL（`Class "App\Repositories\VerificationCodeRepository" not found`）

- [ ] **Step 3: 建立 Repository**

`app/Repositories/VerificationCodeRepository.php`：

```php
<?php

namespace App\Repositories;

use App\Models\VerificationCode;

class VerificationCodeRepository extends Repository
{
    use RepositoryTrait;

    public function model(): string
    {
        return VerificationCode::class;
    }

    public function create(array $data): VerificationCode
    {
        return VerificationCode::create($data);
    }

    public function latestUnverified(string $type, string $identifier): ?VerificationCode
    {
        return VerificationCode::where('type', $type)
            ->where('identifier', $identifier)
            ->whereNull('verified_at')
            ->latest()
            ->first();
    }

    public function invalidateActive(string $type, string $identifier): void
    {
        VerificationCode::where('type', $type)
            ->where('identifier', $identifier)
            ->whereNull('verified_at')
            ->update(['expires_at' => now()]);
    }
}
```

- [ ] **Step 4: UserRepository 加 findByPhone**

`app/Repositories/UserRepository.php`，在 `findByEmail` 下方加：

```php
    public function findByPhone(string $phone): ?User
    {
        return User::where('phone', $phone)->first();
    }
```

- [ ] **Step 5: 跑測試確認通過**

Run: `./vendor/bin/sail artisan test --filter=VerificationCodeRepositoryTest`
Expected: PASS

- [ ] **Step 6: Pint 並 commit**

```bash
./vendor/bin/sail bin pint --dirty --format agent
git add app/Repositories/VerificationCodeRepository.php app/Repositories/UserRepository.php tests/Feature/VerificationCodeRepositoryTest.php
git commit -m "[新增] VerificationCodeRepository 與 UserRepository::findByPhone"
```

---

### Task 3: MailOtpService 與 OtpCodeMail（Email 單獨發送）

**Files:**
- Create: `app/Mail/OtpCodeMail.php`
- Create: `resources/views/emails/otp-code.blade.php`
- Create: `app/Services/MailOtpService.php`
- Test: `tests/Feature/MailOtpServiceTest.php`

**Interfaces:**
- Produces:
  - `App\Mail\OtpCodeMail`（建構式 `public string $code`，subject `您的驗證碼`，view `emails.otp-code`）
  - `MailOtpService::send(string $email, string $code): void`

- [ ] **Step 1: 寫失敗測試**

`tests/Feature/MailOtpServiceTest.php`：

```php
<?php

use App\Mail\OtpCodeMail;
use App\Services\MailOtpService;
use Illuminate\Support\Facades\Mail;

it('send 會寄出含驗證碼的 OtpCodeMail', function () {
    Mail::fake();

    (new MailOtpService())->send('user@example.com', '654321');

    Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) {
        return $mail->hasTo('user@example.com') && $mail->code === '654321';
    });
});
```

- [ ] **Step 2: 跑測試確認失敗**

Run: `./vendor/bin/sail artisan test --filter=MailOtpServiceTest`
Expected: FAIL（`Class "App\Services\MailOtpService" not found`）

- [ ] **Step 3: 建立 Mailable**

`app/Mail/OtpCodeMail.php`：

```php
<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpCodeMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '您的驗證碼');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp-code');
    }
}
```

- [ ] **Step 4: 建立 blade view**

`resources/views/emails/otp-code.blade.php`：

```blade
<p>您好，</p>
<p>您的驗證碼為：<strong style="font-size:20px;letter-spacing:3px;">{{ $code }}</strong></p>
<p>此驗證碼將於 10 分鐘後失效，請儘速完成驗證。</p>
<p>若您並未申請此驗證，請忽略本信。</p>
```

- [ ] **Step 5: 建立 MailOtpService**

`app/Services/MailOtpService.php`：

```php
<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use Illuminate\Support\Facades\Mail;

class MailOtpService
{
    public function send(string $email, string $code): void
    {
        Mail::to($email)->send(new OtpCodeMail($code));
    }
}
```

- [ ] **Step 6: 跑測試確認通過**

Run: `./vendor/bin/sail artisan test --filter=MailOtpServiceTest`
Expected: PASS

- [ ] **Step 7: Pint 並 commit**

```bash
./vendor/bin/sail bin pint --dirty --format agent
git add app/Mail/OtpCodeMail.php resources/views/emails/otp-code.blade.php app/Services/MailOtpService.php tests/Feature/MailOtpServiceTest.php
git commit -m "[新增] MailOtpService 與 OtpCodeMail（Email OTP 寄送）"
```

---

### Task 4: VerificationService（核心編排）

**Files:**
- Create: `app/Services/VerificationService.php`
- Test: `tests/Feature/VerificationServiceTest.php`

**Interfaces:**
- Consumes: `VerificationCodeRepository`、`UserRepository`、`SMSService::Send($systemId, $systemName, $phone, $subject, $message): JsonResponse`、`MailOtpService::send`、`VerificationTypeEnum`、`APILib::ErrorReturn`
- Produces:
  - `VerificationService::issue(string $type, string $identifier): void`（產碼→作廢舊碼→存檔→依 type 寄送；60 秒冷卻）
  - `VerificationService::verify(string $type, string $identifier, string $code): void`（驗證成功回寫 `users.phone_verified_at` / `email_verified_at`；失敗丟 `HttpResponseException`）

- [ ] **Step 1: 寫失敗測試**

`tests/Feature/VerificationServiceTest.php`：

```php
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

    $code = VerificationCode::where('type', 'sms')->where('identifier', '0912345678')->latest()->first();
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
    $code = VerificationCode::where('identifier', '0912345678')->latest()->first()->code;

    $this->service->verify(VerificationTypeEnum::Sms->value, '0912345678', $code);

    expect($user->fresh()->phone_verified_at)->not->toBeNull();
});

it('verify 錯誤碼會累加 attempts 並丟例外', function () {
    $this->service->issue(VerificationTypeEnum::Sms->value, '0912345678');

    expect(fn () => $this->service->verify(VerificationTypeEnum::Sms->value, '0912345678', '000000'))
        ->toThrow(HttpResponseException::class);

    expect(VerificationCode::where('identifier', '0912345678')->latest()->first()->attempts)->toBe(1);
});

it('verify 過期碼會丟例外', function () {
    VerificationCode::create([
        'type' => 'sms', 'identifier' => '0912345678', 'code' => '123456',
        'expires_at' => now()->subMinute(),
    ]);

    expect(fn () => $this->service->verify(VerificationTypeEnum::Sms->value, '0912345678', '123456'))
        ->toThrow(HttpResponseException::class);
});
```

- [ ] **Step 2: 跑測試確認失敗**

Run: `./vendor/bin/sail artisan test --filter=VerificationServiceTest`
Expected: FAIL（`Class "App\Services\VerificationService" not found`）

- [ ] **Step 3: 建立 VerificationService**

`app/Services/VerificationService.php`：

```php
<?php

namespace App\Services;

use App\Enums\VerificationTypeEnum;
use App\Libraries\APILib;
use App\Models\VerificationCode;
use App\Repositories\UserRepository;
use App\Repositories\VerificationCodeRepository;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;

class VerificationService
{
    private const COOLDOWN_SECONDS = 60;
    private const EXPIRES_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    private string $source;
    private VerificationCodeRepository $codeRepository;
    private UserRepository $userRepository;
    private SMSService $smsService;
    private MailOtpService $mailOtpService;

    public function __construct()
    {
        $this->source         = 'VerificationService';
        $this->codeRepository = new VerificationCodeRepository();
        $this->userRepository = new UserRepository();
        $this->smsService     = new SMSService();
        $this->mailOtpService = new MailOtpService();
    }

    public function issue(string $type, string $identifier): void
    {
        $this->assertNotInCooldown($type, $identifier);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // 作廢同 (type, identifier) 舊未驗證碼，再寫入新碼
        $this->codeRepository->invalidateActive($type, $identifier);
        $this->codeRepository->create([
            'type'       => $type,
            'identifier' => $identifier,
            'code'       => $code,
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
        ]);

        if ($type === VerificationTypeEnum::Sms->value) {
            $this->sendSms($identifier, $code);
        } else {
            $this->mailOtpService->send($identifier, $code);
        }
    }

    public function verify(string $type, string $identifier, string $code): void
    {
        $record = $this->codeRepository->latestUnverified($type, $identifier);

        if (! $record instanceof VerificationCode) {
            $this->fail('驗證碼不存在或已使用');
        }

        if ($record->expires_at->isPast()) {
            $this->fail('驗證碼已過期，請重新發送');
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $this->fail('錯誤次數過多，請重新發送');
        }

        if (! hash_equals($record->code, $code)) {
            $record->increment('attempts');
            $this->fail('驗證碼錯誤');
        }

        $record->forceFill(['verified_at' => now()])->save();
        $this->markUserVerified($type, $identifier);
    }

    private function assertNotInCooldown(string $type, string $identifier): void
    {
        $latest = $this->codeRepository->latestUnverified($type, $identifier);

        if ($latest && $latest->created_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
            $this->fail('發送過於頻繁，請稍候再試');
        }
    }

    private function sendSms(string $phone, string $code): void
    {
        $message  = "您的驗證碼為 {$code}，" . self::EXPIRES_MINUTES . ' 分鐘內有效。';
        $response = $this->smsService->Send((string) Str::uuid(), 'register-otp', $phone, '驗證碼', $message);

        if ($response->getStatusCode() !== 200) {
            $this->fail('簡訊發送失敗，請稍後再試');
        }
    }

    private function markUserVerified(string $type, string $identifier): void
    {
        if ($type === VerificationTypeEnum::Sms->value) {
            $user = $this->userRepository->findByPhone($identifier);
            $user?->forceFill(['phone_verified_at' => now()])->save();

            return;
        }

        $user = $this->userRepository->findByEmail($identifier);
        $user?->forceFill(['email_verified_at' => now()])->save();
    }

    private function fail(string $message): never
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(source: $this->source, message: $message, httpCode: 422)
        );
    }
}
```

- [ ] **Step 4: 跑測試確認通過**

Run: `./vendor/bin/sail artisan test --filter=VerificationServiceTest`
Expected: PASS（6 個案例）

- [ ] **Step 5: Pint 並 commit**

```bash
./vendor/bin/sail bin pint --dirty --format agent
git add app/Services/VerificationService.php tests/Feature/VerificationServiceTest.php
git commit -m "[新增] VerificationService 編排 OTP 產碼/寄送/驗證"
```

---

### Task 5: 串接註冊流程（Request / AuthService / AuthController / routes）

**Files:**
- Modify: `app/Http/Requests/Auth/FrontendRegisterRequest.php`（加 `phone` 規則）
- Create: `app/Http/Requests/Auth/VerifySmsRequest.php`
- Create: `app/Http/Requests/Auth/VerifyEmailRequest.php`
- Create: `app/Http/Requests/Auth/ResendCodeRequest.php`
- Modify: `app/Services/AuthService.php`（register 不發 token + issue OTP；login 加未驗證擋下）
- Modify: `app/Http/Controllers/AuthController.php`（加 `verifySms` / `verifyEmail` / `resend`）
- Modify: `routes/api.php`（加三條 verify 路由）
- Test: `tests/Feature/RegistrationVerificationTest.php`

**Interfaces:**
- Consumes: `VerificationService::issue` / `verify`、`VerificationTypeEnum`、`APILib`
- Produces:
  - `POST /api/register`（回 `data.user_id`、`data.message`，不發 token）
  - `POST /api/verify/sms` `{phone, code}`、`POST /api/verify/email` `{email, code}`、`POST /api/verify/resend` `{type, identifier}`
  - `AuthService::login` 對未完成驗證的帳號丟 403

- [ ] **Step 1: 寫失敗測試**

`tests/Feature/RegistrationVerificationTest.php`：

```php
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

    $smsCode   = VerificationCode::where('type', 'sms')->where('identifier', '0912345678')->latest()->first()->code;
    $emailCode = VerificationCode::where('type', 'email')->where('identifier', 'ming@example.com')->latest()->first()->code;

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
```

- [ ] **Step 2: 跑測試確認失敗**

Run: `./vendor/bin/sail artisan test --filter=RegistrationVerificationTest`
Expected: FAIL（route `/api/verify/sms` 不存在 / register 仍發 token）

- [ ] **Step 3: FrontendRegisterRequest 加 phone**

`app/Http/Requests/Auth/FrontendRegisterRequest.php` 的 `rules()` 加一行、`messages()` 加對應訊息：

```php
    public function rules(): array
    {
        return [
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|email|unique:users,email',
            'phone'                 => 'required|regex:/^09\d{8}$/|unique:users,phone',
            'password'              => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string|min:8',
        ];
    }
```

`messages()` 內加：

```php
            'phone.required' => 'Phone is required.',
            'phone.regex'    => 'Phone must be a valid Taiwan mobile number (09XXXXXXXX).',
            'phone.unique'   => 'Phone already registered.',
```

- [ ] **Step 4: 建立三個 verify Request**

`app/Http/Requests/Auth/VerifySmsRequest.php`：

```php
<?php

namespace App\Http\Requests\Auth;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class VerifySmsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'phone' => 'required|regex:/^09\d{8}$/',
            'code'  => 'required|string|size:6',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Verify SMS',
                message: APILib::FormatError($validator)
            )
        );
    }
}
```

`app/Http/Requests/Auth/VerifyEmailRequest.php`：

```php
<?php

namespace App\Http\Requests\Auth;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class VerifyEmailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'code'  => 'required|string|size:6',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Verify Email',
                message: APILib::FormatError($validator)
            )
        );
    }
}
```

`app/Http/Requests/Auth/ResendCodeRequest.php`：

```php
<?php

namespace App\Http\Requests\Auth;

use App\Enums\VerificationTypeEnum;
use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ResendCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type'       => ['required', Rule::in(VerificationTypeEnum::values())],
            'identifier' => 'required|string',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Resend Code',
                message: APILib::FormatError($validator)
            )
        );
    }
}
```

- [ ] **Step 5: AuthService 改寫 register 與 login**

`app/Services/AuthService.php`：

a. 建構式加入 `VerificationService`：

```php
    private string $source;
    private UserRepository $userRepository;
    private SocialMapRepository $socialMapRepository;
    private VerificationService $verificationService;

    public function __construct()
    {
        $this->source               = 'AuthService';
        $this->userRepository       = new UserRepository();
        $this->socialMapRepository  = new SocialMapRepository();
        $this->verificationService  = new VerificationService();
    }
```

並在檔案頂端 `use` 區加：

```php
use App\Enums\VerificationTypeEnum;
```

b. `register()` 改為（建立帶 phone 的未驗證 user、不發 token、issue 兩組 OTP）：

```php
    public function register(array $data): array
    {
        $user = $this->userRepository->create([
            'ulid'       => (string) Str::ulid(),
            'name'       => $data['name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'],
            'password'   => isset($data['password']) ? Hash::make($data['password']) : null,
            'company_id' => 0,
            'created_by' => 0,
        ]);

        $this->verificationService->issue(VerificationTypeEnum::Sms->value, $user->phone);
        $this->verificationService->issue(VerificationTypeEnum::Email->value, $user->email);

        return [
            'user_id' => $user->id,
            'message' => '驗證碼已寄出，請完成手機與 Email 驗證',
        ];
    }
```

c. `loginWithEmail()` 在密碼檢查通過後、回傳 token 前加未驗證擋下：

```php
        if (! $user || ! Hash::check($password, $user->password))
        {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: 'Email 或密碼錯誤'
                )
            );
        }

        if (is_null($user->phone_verified_at) || is_null($user->email_verified_at)) {
            throw new HttpResponseException(
                APILib::ErrorReturn(
                    source: $this->source,
                    message: '帳號尚未完成驗證，請先完成手機與 Email 驗證',
                    httpCode: 403
                )
            );
        }

        return [
            'user'  => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
```

- [ ] **Step 6: AuthController 加三個方法**

`app/Http/Controllers/AuthController.php`：

a. 頂端 `use` 加：

```php
use App\Enums\VerificationTypeEnum;
use App\Http\Requests\Auth\ResendCodeRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Requests\Auth\VerifySmsRequest;
use App\Services\VerificationService;
```

b. 建構式注入 `VerificationService`（沿用非 DI）：

```php
    private AuthService $authService;
    private VerificationService $verificationService;

    public function __construct(Request $request)
    {
        $this->authService         = new AuthService();
        $this->verificationService = new VerificationService();
    }
```

c. 加三個方法：

```php
    public function verifySms(VerifySmsRequest $request): JsonResponse
    {
        $this->verificationService->verify(
            VerificationTypeEnum::Sms->value,
            $request->validated('phone'),
            $request->validated('code')
        );

        return APILib::SuccessReturn(['message' => '手機驗證成功']);
    }

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $this->verificationService->verify(
            VerificationTypeEnum::Email->value,
            $request->validated('email'),
            $request->validated('code')
        );

        return APILib::SuccessReturn(['message' => 'Email 驗證成功']);
    }

    public function resend(ResendCodeRequest $request): JsonResponse
    {
        $this->verificationService->issue(
            $request->validated('type'),
            $request->validated('identifier')
        );

        return APILib::SuccessReturn(['message' => '驗證碼已重新發送']);
    }
```

- [ ] **Step 7: routes/api.php 加路由**

在 `// auth` 區塊（`/login` 之後）加：

```php
Route::post('/verify/sms', [AuthController::class, 'verifySms'])->name('verify.sms');
Route::post('/verify/email', [AuthController::class, 'verifyEmail'])->name('verify.email');
Route::post('/verify/resend', [AuthController::class, 'resend'])->name('verify.resend');
```

- [ ] **Step 8: 跑測試確認通過**

Run: `./vendor/bin/sail artisan test --filter=RegistrationVerificationTest`
Expected: PASS（5 個案例）

- [ ] **Step 9: 全套測試與 Pint**

Run: `./vendor/bin/sail artisan test --filter=Verification && ./vendor/bin/sail artisan test --filter=Registration && ./vendor/bin/sail bin pint --dirty --format agent`
Expected: 全 PASS

- [ ] **Step 10: commit**

```bash
git add app/Http/Requests/Auth/ app/Services/AuthService.php app/Http/Controllers/AuthController.php routes/api.php tests/Feature/RegistrationVerificationTest.php
git commit -m "[新增] 註冊串接 SMS/Email 雙重驗證流程（register/verify/resend + login 擋未驗證）"
```

---

### Task 6: Swagger 文件（與 API 同步）

**Files:**
- Modify: `app/Docs/Auth/RegisterDoc.php`（requestBody 加 `phone`）
- Create: `app/Docs/Auth/VerifyDoc.php`（`/api/verify/sms`、`/api/verify/email`）
- Create: `app/Docs/Auth/ResendDoc.php`（`/api/verify/resend`）

**Interfaces:**
- Consumes: 既有 `#/components/schemas/ErrorResponse`、`ValidationErrorResponse`（比照 `LoginDoc`）
- Produces: register/verify/resend 三端點 OpenAPI 文件

- [ ] **Step 1: RegisterDoc 加 phone 欄位**

`app/Docs/Auth/RegisterDoc.php` 的 register requestBody schema `required` 加入 `'phone'`、`properties` 加：

```php
        new OA\Property(property: 'phone', description: '台灣手機號碼', type: 'string', example: '0912345678'),
```

- [ ] **Step 2: 建立 VerifyDoc**

`app/Docs/Auth/VerifyDoc.php`：

```php
<?php

namespace App\Docs\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/verify/sms',
    summary: '手機簡訊驗證',
    description: '提交手機收到的 6 位數驗證碼，通過後寫入 phone_verified_at。',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['phone', 'code'],
            properties: [
                new OA\Property(property: 'phone', type: 'string', example: '0912345678'),
                new OA\Property(property: 'code', type: 'string', example: '123456'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(response: 200, description: '驗證成功'),
        new OA\Response(response: 422, description: '驗證碼錯誤 / 過期 / 次數過多', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
#[OA\Post(
    path: '/api/verify/email',
    summary: 'Email 驗證',
    description: '提交 Email 收到的 6 位數驗證碼，通過後寫入 email_verified_at。',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'code'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                new OA\Property(property: 'code', type: 'string', example: '123456'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(response: 200, description: '驗證成功'),
        new OA\Response(response: 422, description: '驗證碼錯誤 / 過期 / 次數過多', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
class VerifyDoc {}
```

- [ ] **Step 3: 建立 ResendDoc**

`app/Docs/Auth/ResendDoc.php`：

```php
<?php

namespace App\Docs\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/verify/resend',
    summary: '重新發送驗證碼',
    description: '依 type（sms / email）對 identifier 重發 OTP，60 秒內冷卻會回 422。',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['type', 'identifier'],
            properties: [
                new OA\Property(property: 'type', type: 'string', enum: ['sms', 'email'], example: 'sms'),
                new OA\Property(property: 'identifier', type: 'string', description: '手機號或 email（依 type）', example: '0912345678'),
            ]
        )
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(response: 200, description: '已重新發送'),
        new OA\Response(response: 422, description: '冷卻中 / 參數錯誤', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
    ]
)]
class ResendDoc {}
```

- [ ] **Step 4: 產生 Swagger 並確認無誤**

Run: `./vendor/bin/sail artisan l5-swagger:generate`
Expected: 無錯誤輸出

- [ ] **Step 5: Pint 並 commit（連同前一 Task 的 API 一起補文件，如已分開則單獨 commit）**

```bash
./vendor/bin/sail bin pint --dirty --format agent
git add app/Docs/Auth/
git commit -m "[新增] register/verify/resend Swagger 文件"
```

---

## 收尾驗證

- [ ] 全套相關測試：`./vendor/bin/sail artisan test --filter=Verification && ./vendor/bin/sail artisan test --filter=Registration`
- [ ] `.env.example` 補上 `SMS_URL` / `SMS_ACC` / `SMS_MIMA` / `SMS_POINTS_WARNING` 與 Gmail SMTP `MAIL_*`（若尚未存在）
- [ ] 確認 register → verify sms → verify email → login 全流程在測試中綠燈

## 範圍外（不在本計畫）

- Web Inertia（`RegisteredUserController`）串接
- 後台 Filament 驗證碼管理頁
- 簡訊狀態回報 callback、語音/WhatsApp、國際號碼
- `SMSSend` model UUID vs ulid 風格統一（僅記錄）
