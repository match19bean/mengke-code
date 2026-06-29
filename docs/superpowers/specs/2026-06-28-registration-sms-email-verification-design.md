# 註冊簡訊（SMS）+ Email 雙重驗證 設計文件

**日期**：2026-06-28
**狀態**：待實作（spec 待使用者確認）

---

## 背景與目標

會員註冊時需同時通過 **手機簡訊 OTP** 與 **Email OTP** 驗證，兩者皆通過後帳號才啟用（可登入、取得 token）。

1. 建立 **可單獨呼叫** 的 SMS 發送 service（三竹 Mitake HTTP API v2.14）
2. 建立 **可單獨呼叫** 的 Email 發送 service（Gmail SMTP）
3. 以 `VerificationService` 編排兩者，串接到 **API（Sanctum）註冊流程**
4. 新增驗證碼資料表，並於 `users` 補手機與驗證時間欄位

### 範圍與決策

- **只接 API（Sanctum）流程**：`AuthController` / `AuthService`，沿用既有 `new Repository()` + `APILib` 回應 pattern。Web Inertia 註冊（`RegisteredUserController`）本期不動。
- **Email 驗證採 OTP 數字碼**（非 magic link），與 SMS 一致，方便 SPA / App 統一輸入。
- **gating：先建帳號 → 驗證後啟用**。register 立即建立未驗證 user 但 **不發 token**；`phone_verified_at` 與 `email_verified_at` 皆有值後才可登入。

---

## 領域模型

```
User (會員) 1 ──< VerificationCode (一次性驗證碼，sms / email 兩種 type)
```

- `User`：新增 `phone`、`phone_verified_at`；沿用既有 `email_verified_at`
- `VerificationCode`：單一表涵蓋 sms 與 email 兩種管道的 OTP

---

## 資料表變更

### `users` 加欄位（migration）

| 欄位 | 型別 | 規則 |
|---|---|---|
| `phone` | string | **required + unique**，台灣手機格式 `09xxxxxxxx` |
| `phone_verified_at` | timestamp nullable | 手機驗證通過時間 |

- `email`：沿用，**unique**（既有 `FrontendRegisterRequest` 已 `unique:users,email`）
- `email_verified_at`：既有欄位，沿用

### 新表 `verification_codes`（migration）

| 欄位 | 型別 | 說明 |
|---|---|---|
| `id` | bigint PK | |
| `type` | string | `sms` / `email`（對應 `VerificationTypeEnum`） |
| `identifier` | string | 手機號或 email（依 type） |
| `code` | string(6) | 6 位數字 |
| `expires_at` | timestamp | 過期時間（建立後 10 分鐘） |
| `verified_at` | timestamp nullable | 驗證成功時間 |
| `attempts` | unsignedTinyInteger | 錯誤嘗試次數（上限 5） |
| `created_at` / `updated_at` | timestamp | |

- index：`(type, identifier)`
- 同一 `(type, identifier)` 重發時，作廢舊有未驗證碼（僅保留最新一筆有效）

---

## 驗證格式（FormRequest 規則）

- `name`：`required|string|max:255`
- `email`：`required|email|unique:users,email`
- `phone`：`required|unique:users,phone|regex:/^09\d{8}$/`（台灣手機 09 開頭共 10 碼）
- `password`：`required|string|min:8|confirmed`

驗證失敗沿用既有 `failedValidation()` → `APILib::FormatError()` + `HttpResponseException(APILib::ErrorReturn(...))`（比照 `FrontendRegisterRequest`）。

---

## 兩個獨立 Service

### SMS 子系統（已存在，台灣手機專用）

採用專案**既有的 SMS 子系統**（非新建精簡 service），含 DB 發送記錄、黑名單、點數通知。對接 Mitake v2.14。**僅接受台灣手機號碼 `09XXXXXXXX`，不處理國碼**。

**組成**

- `app/Http/Controllers/SMSController::SendSMS(Request)`：入口，驗證 `systemId / systemName / phone / message`，`phone` 以 `APILib::verityPhone()`（`/^09[0-9]{8}$/`）驗格式後交給 Service。
- `app/Services/SMSService::Send($systemId, $systemName, $phone, $subject, $message)`：黑名單檢查 → 寫 `sms_send` 記錄 → `POST {SMS_URL}/api/mtk/SmSend?CharsetURL=UTF8`（`dstaddr=$phone`、`smbody=$message`、`destname=$systemName`、`smsPointFlag=1`）→ 解析回應 → 回寫 `sms_id / cost / status` → 點數低於門檻時 Google Chat 通知。
- `app/Models/SMSSend`（`sms_send` 表，UUID 主鍵、SoftDeletes）、`app/Repositories/SMSSendRepository`。
- `app/Models/SMSBlackList`（`black_list` 表）、`app/Repositories/SMSBlackListRepository::SelectByPhone($phone)`（單一台灣號碼比對）。

**台灣化改寫（本次）**

- `sms_send`、`black_list` 兩張表 **移除 `country_code`、`phone_number` 欄位**，只保留單一 `phone`（`09XXXXXXXX`）。
- `SMSController::SendSMS` 移除 `countryCode`、`phoneNumber` 參數與其驗證，改用 `APILib::verityPhone()` 驗台灣格式。
- `SMSService::Send` 簽章去掉 `$countryCode`、`$phoneNumber`；`dstaddr` 直接帶 `$phone`。
- `SMSBlackListRepository::SelectByPhone` 改單一參數，只查 `phone`。

**回應解析（既有 `ParseMitakeSendResponse`）**

- 回傳 key=value 文字，`msgid` 非空且 `statuscode` 為數字 → 視為成功；對照 PDF 附錄二（字母如 `e` 帳密錯、`v` 無效手機號、`*` 系統錯為失敗）。
- 連線須 TLS v1.2 以上、併發 ≤ 15 條、發送主機 IP 需先向三竹鎖定。
- 設定走 `config/sms.php`（`sms.url` / `sms.account` / `sms.password` / `sms.points_warning`），對應 `.env`：`SMS_URL`（三竹網域，PDF 寫 `{三竹網域名稱}`）、`SMS_ACC`、`SMS_MIMA`、`SMS_POINTS_WARNING`。

> **已修（本次一併）**：
> 1. `SMSService` 改走 `config('sms.*')`，不再直接 `env()`。
> 2. `SMSController` / `SMSService` 回應對齊本專案 `APILib`：`SuccessReturn([...])` 傳單一陣列、`ErrorReturn(source, message, systemMessage, httpCode)` 改帶可讀中文訊息（取代別專案遺留的數字碼）。
>
> **仍保留（僅記錄，可接受）**：`SMSSend` model 用 `boot()`＋`Str::uuid()`；本案 `users` 等改用 `Str::ulid()`，風格不一致。

**接入驗證流程**：`VerificationService` 發送 SMS OTP 時呼叫 `SMSService::Send(...)`，`systemName` 帶固定來源識別（如 `register-otp`），`message` 帶 OTP 內容。

### `MailOtpService`（Email 單獨發送）

- 使用 Laravel 內建 `smtp` mailer（`.env` 設 Gmail SMTP：`MAIL_MAILER=smtp`、`MAIL_HOST=smtp.gmail.com`、`MAIL_PORT=587`、帳號 + App Password、`MAIL_ENCRYPTION=tls`）。
- `send(string $email, string $code): void` → 寄出一個 `Mailable`（`OtpCodeMail`，含 6 碼與有效時間說明）。
- 可單獨呼叫發送任意 Email OTP。

---

## VerificationService（編排）

- `new SMSService()` + `new MailOtpService()`（沿用專案非 DI 慣例）。
- `issue(string $type, string $identifier): void`
  - rate limit / 冷卻檢查（見下）
  - 產生 6 位數字碼，作廢同 `(type, identifier)` 舊碼，寫入 `verification_codes`（`expires_at = now()+10min`）
  - 依 `type` 呼叫 `SMSService::Send(...)`（sms）或 `MailOtpService::send(...)`（email）發送
- `verify(string $type, string $identifier, string $code): bool`
  - 取最新一筆未驗證碼，檢查未過期、`attempts < 5`、`code` 相符
  - 成功 → 寫 `verified_at`，並回寫對應 `users.phone_verified_at` / `email_verified_at`
  - 失敗 → `attempts++`，丟錯（過期 / 次數超過 / 不符 各自訊息）

---

## 註冊 → 驗證流程（API 端點）

| Method | 路由 | 說明 | 需 token |
|---|---|---|---|
| POST | `/api/register` | 建立未驗證 user（不發 token）→ 同時 issue SMS + Email OTP → 回 `{ user_id, message }` | 否 |
| POST | `/api/verify/sms` | body `{ phone, code }`，通過寫 `phone_verified_at` | 否 |
| POST | `/api/verify/email` | body `{ email, code }`，通過寫 `email_verified_at` | 否 |
| POST | `/api/verify/resend` | body `{ identifier, type }`，重發（含冷卻） | 否 |

- verify / resend 端點 **公開**（此時尚未發 token），靠 `phone` / `email` + `code` 識別。
- `AuthService::register()` 改為：建立 user 後 **不再立即 `createToken`**，改呼叫 `VerificationService::issue()` 兩次，回傳待驗證狀態。
- `AuthService::login()` 加判斷：`phone_verified_at` 或 `email_verified_at` 任一為空 → `throw HttpResponseException(APILib::ErrorReturn(..., '帳號尚未完成驗證'))`，不發 token。
- 兩者皆驗證後，使用者以 `/api/login` 正常取得 token。

---

## 防濫用 / 邊界條件

- **寄送冷卻**：同 `(type, identifier)` 60 秒內不可重發。以 DB 判斷（最新一筆未驗證碼的 `created_at` 在 60 秒內即拒絕），不依賴 `RateLimiterService`（該服務是 Livewire 登入節流的 UI 工具，用途不符）。
- **碼有效期**：10 分鐘（`expires_at`）。
- **錯誤上限**：同一碼錯 5 次即失效（`attempts`），需重發。
- 驗證成功或過期的碼即失效（不可重複使用）；重發時作廢同 `(type, identifier)` 舊未驗證碼。
- Mitake 發送計費 → 發送前先過冷卻檢查。

---

## 待新增檔案

- Migration：`users` 加 `phone` / `phone_verified_at`；建立 `verification_codes`
- `app/Enums/VerificationTypeEnum.php`（`Sms` / `Email`，`use EnumToArray`）
- `app/Models/VerificationCode.php`
- `app/Repositories/VerificationCodeRepository.php`（比照 `UserRepository`）
- `app/Services/{MailOtpService,VerificationService}.php`
- `app/Mail/OtpCodeMail.php` + 對應 blade view
- `app/Http/Requests/Auth/{VerifySmsRequest,VerifyEmailRequest,ResendCodeRequest}.php`
- `app/Http/Controllers/AuthController.php` 加 `verifySms` / `verifyEmail` / `resend` 方法
- Swagger Docs：`app/Docs/Auth/*`（register/verify/resend，與 API 同 commit）
- 測試：`tests/Feature/RegistrationVerificationTest`（含 SMS / Mail fake）

> SMS 子系統（`SMSController` / `SMSService` / `SMSSend` / `SMSBlackList` / `sms_send` / `black_list`）**已存在並已台灣化**，不需新建。

## 待修改檔案

- `routes/api.php`：加 `/verify/sms`、`/verify/email`、`/verify/resend`
- `app/Http/Requests/Auth/FrontendRegisterRequest.php`：加 `phone` 規則
- `app/Models/User.php`：`phone_verified_at` cast、`$fillable`/`$guarded` 確認
- `app/Services/AuthService.php`：`register()` 改不發 token + issue OTP；`login()` 加未驗證擋下
- `.env.example`：`SMS_URL` / `SMS_ACC` / `SMS_MIMA` / `SMS_POINTS_WARNING`、Gmail SMTP `MAIL_*`

## 已完成（本次）

- `sms_send` / `black_list` migration：移除 `country_code`、`phone_number`，收斂為單一 `phone`（`09XXXXXXXX`）；兩表已實跑 migrate
- `SMSController::SendSMS`、`SMSService::Send`、`SMSBlackListRepository::SelectByPhone`：去國碼、改台灣手機格式（`APILib::verityPhone()`）
- 新增 `config/sms.php`，`SMSService` 改走 `config('sms.*')`（移除直接 `env()`）
- `SMSController` / `SMSService` 回應對齊本專案 `APILib`（`SuccessReturn([...])`、`ErrorReturn(source, message, …)` 帶中文訊息）

---

## 不做（YAGNI，需要再提）

- Web Inertia（`RegisteredUserController`）串接
- 後台 Filament 驗證碼管理頁
- 語音驗證 / WhatsApp / 國際手機號碼格式
- 簡訊狀態回報 callback（Mitake `response` 參數）
