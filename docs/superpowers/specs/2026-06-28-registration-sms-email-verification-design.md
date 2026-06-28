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

### `SmsService`（SMS 單獨發送，provider-agnostic 命名）

- 類別與設定皆採 **通用命名**，不綁特定供應商；目前實作對接 Mitake v2.14，但對外介面與檔名不出現 Mitake，未來換商只需改 `SmsService` 內部 + `config/sms.php`。
- **不建 interface / driver / manager 抽象層**（YAGNI：只有一家供應商；待真正出現第二家再抽，避免單一實作的過度設計）。
- 憑證放 `config/sms.php`（讀 `.env`：`SMS_USERNAME`、`SMS_PASSWORD`、`SMS_BASE_URL`），**不在程式內直接 `env()`**。
- `SMS_BASE_URL`＝三竹提供的網域名稱（PDF 寫 `{三竹網域名稱}`，未寫死，需向三竹申請後填入）。
- `send(string $phone, string $message): bool`
  - `POST {base_url}/api/mtk/SmSend?CharsetURL=UTF-8`（`CharsetURL` 為 query string）
  - Request 參數：`username`、`password`、`dstaddr`（收訊號碼，格式 `0912345678`，與本案 phone 驗證一致）、`smbody`（內容，**須 URL encode**；如需換行填 ASCII Code 6，本案 OTP 不需要）
  - 回傳為 key=value 文字（含 `statuscode`、`msgid`、`AccountPoint`）
  - **成功判定**：`statuscode` 為非負數字（`0` 預約中／`1`、`2` 已送達業者／`4` 已送達手機）→ 成功，即時發送預期回 `1`；為**字母或負值即失敗**（`e` 帳密錯、`v` 無效手機號、`*` 系統錯、`s` 帳務失敗…，見 PDF 附錄二）
  - 失敗 → `throw new HttpResponseException(APILib::ErrorReturn(source: 'SmsService', ...))`
- `queryBalance(): int`
  - **`POST {base_url}/api/mtk/SmQuery`（不帶 `msgid` 參數即為帳號餘額查詢）**，回傳 `AccountPoint=剩餘額度`，解析後回傳（可單獨呼叫）

> Mitake 整合細節已對照 `HTTP_MitakeAPI_v2.14.pdf`（透過 ghostscript 抽文字）核對：`SmSend` 單筆發送、`SmQuery` 帳號餘額查詢、附錄二 statuscode 對照表。連線須 TLS v1.2 以上、併發連線 ≤ 15 條、發送主機 IP 需先向三竹鎖定。

### `MailOtpService`（Email 單獨發送）

- 使用 Laravel 內建 `smtp` mailer（`.env` 設 Gmail SMTP：`MAIL_MAILER=smtp`、`MAIL_HOST=smtp.gmail.com`、`MAIL_PORT=587`、帳號 + App Password、`MAIL_ENCRYPTION=tls`）。
- `send(string $email, string $code): void` → 寄出一個 `Mailable`（`OtpCodeMail`，含 6 碼與有效時間說明）。
- 可單獨呼叫發送任意 Email OTP。

---

## VerificationService（編排）

- `new SmsService()` + `new MailOtpService()`（沿用專案非 DI 慣例）。
- `issue(string $type, string $identifier): void`
  - rate limit / 冷卻檢查（見下）
  - 產生 6 位數字碼，作廢同 `(type, identifier)` 舊碼，寫入 `verification_codes`（`expires_at = now()+10min`）
  - 依 `type` 呼叫 `MitakeSmsService` 或 `MailOtpService` 發送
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

- **寄送冷卻**：同 `(type, identifier)` 60 秒內不可重發（複用既有 `RateLimiterService`）。
- **碼有效期**：10 分鐘。
- **錯誤上限**：同一碼錯 5 次即失效，需重發。
- 驗證成功或過期的碼即失效（不可重複使用）。
- Mitake 發送計費 → 任何 SMS 發送前先過 rate limit。

---

## 待新增檔案

- `config/sms.php`
- Migration：`users` 加 `phone` / `phone_verified_at`；建立 `verification_codes`
- `app/Enums/VerificationTypeEnum.php`（`Sms` / `Email`，`use EnumToArray`）
- `app/Models/VerificationCode.php`
- `app/Repositories/VerificationCodeRepository.php`（比照 `UserRepository`）
- `app/Services/{SmsService,MailOtpService,VerificationService}.php`
- `app/Mail/OtpCodeMail.php` + 對應 blade view
- `app/Http/Requests/Auth/{VerifySmsRequest,VerifyEmailRequest,ResendCodeRequest}.php`
- `app/Http/Controllers/AuthController.php` 加 `verifySms` / `verifyEmail` / `resend` 方法
- Swagger Docs：`app/Docs/Auth/*`（register/verify/resend，與 API 同 commit）
- 測試：`tests/Feature/RegistrationVerificationTest`（含 SMS / Mail fake）

## 待修改檔案

- `routes/api.php`：加 `/verify/sms`、`/verify/email`、`/verify/resend`
- `app/Http/Requests/Auth/FrontendRegisterRequest.php`：加 `phone` 規則
- `app/Models/User.php`：`phone_verified_at` cast、`$fillable`/`$guarded` 確認
- `app/Services/AuthService.php`：`register()` 改不發 token + issue OTP；`login()` 加未驗證擋下
- `.env.example`：`SMS_*`、Gmail SMTP `MAIL_*`

---

## 不做（YAGNI，需要再提）

- Web Inertia（`RegisteredUserController`）串接
- 後台 Filament 驗證碼管理頁
- 語音驗證 / WhatsApp / 國際手機號碼格式
- 簡訊狀態回報 callback（Mitake `response` 參數）
