# 交接文件 — 認證 / 驗證 / 簡訊 / 信件 / 課程 API

涵蓋範圍：**登入、註冊、Token、SMS / Email 發送設定、課程（Course）/ 課程會議
（CourseMeeting，含 Zoom 串接）API**，以及各 API 對應的
Controller / Service / Repository / Model / Migration。
（Filament 後台不在本文件範圍內。）

---

## 1. 技術棧與架構慣例

- Laravel 12 / PHP 8.4，跑在 **Laravel Sail（Docker）** 內。
- 認證：**Laravel Sanctum**（Bearer Token，`personal_access_tokens` 表）。
- API 統一回傳格式由 `App\Libraries\APILib` 控制：
  - 成功：`APILib::SuccessReturn($data)` → `{ "message": "success", "data": {...} }`
  - 失敗：`APILib::ErrorReturn(source, message, systemMessage, httpCode)` → `{ "source": ..., "message": ... }`
- 分層：**Controller → Service（商業邏輯）→ Repository（DB 存取）→ Model**。
  - Service / Repository 多以 `new XxxService()` 手動實例化（非建構式注入），維持既有風格。
- 驗證一律用 **FormRequest**；驗證失敗在 `failedValidation()` 內以 `APILib::ErrorReturn` 回傳。
- API 文件：**l5-swagger（OpenAPI attributes）**，定義檔放 `app/Docs/`，與程式碼分離。

> ⚠️ 慣例提醒：多數 FormRequest 的 `failedValidation` 未帶 `httpCode`，會落到
> `ErrorReturn` 預設 **500**（既有行為）。新加的測試 API（`app/Http/Requests/Test/*`）
> 已明確帶 `httpCode: 422`，屬刻意修正，非 bug。

---

## 2. 環境啟動（Sail First）

所有指令一律透過 Sail 執行：

```bash
./vendor/bin/sail up -d                 # 啟動容器
./vendor/bin/sail artisan migrate       # 跑遷移
./vendor/bin/sail artisan test          # 測試
./vendor/bin/sail bin pint --dirty      # 格式化（提交前必跑）
./vendor/bin/sail artisan l5-swagger:generate   # 重新產生 Swagger
```

> 本機開發環境在 WSL2（Ubuntu）下，Windows 端需以 `wsl -d Ubuntu bash -lc '...'` 進入。

---

## 3. 認證機制（Sanctum Token）

- `App\Models\User` 使用 `Laravel\Sanctum\HasApiTokens`。
- **發 Token**：登入 / 社群註冊成功時 `$user->createToken('auth_token')->plainTextToken`。
- **用 Token**：受保護端點呼叫時帶 Header：
  ```
  Authorization: Bearer {token}
  ```
- 受保護路由套 `middleware('auth:sanctum')`（見 `routes/api.php`）。
- 控制器內取使用者：`auth('sanctum')->user()`；FormRequest 內：`$this->user('sanctum')`。
- `config/sanctum.php` 的 `guard` 為 `web`。

---

## 4. API 路由總表（`routes/api.php`）

| Method | Path | 說明 | 需 Token | 控制器方法 |
|---|---|---|---|---|
| GET  | `/api/health` | 健康檢查 | 否 | （closure） |
| POST | `/api/register` | 一般註冊（寄出 SMS+Email 驗證碼） | 否 | `AuthController@register` |
| POST | `/api/socialRegister` | 第三方註冊（直接發 Token） | 否 | `AuthController@socialRegister` |
| POST | `/api/login` | 登入（帳密 / 第三方） | 否 | `AuthController@login` |
| POST | `/api/verify/sms` | 驗證手機 OTP | 否 | `AuthController@verifySms` |
| POST | `/api/verify/email` | 驗證 Email OTP | 否 | `AuthController@verifyEmail` |
| POST | `/api/verify/resend` | 重發 OTP（60 秒冷卻） | 否 | `AuthController@resend` |
| POST | `/api/test/sms` | （測試）發送簡訊 | ✅ admin | `TestController@sendSms` |
| POST | `/api/test/mail` | （測試）發送信件 | ✅ admin | `TestController@sendMail` |
| GET  | `/api/courses` | 課程列表（分頁） | 選擇性 | `CourseController@index` |
| GET  | `/api/courses/{course}` | 課程詳情 | 選擇性 | `CourseController@show` |
| POST | `/api/courses` | 建立課程 | ✅ 本人老師/admin | `CourseController@store` |
| PUT  | `/api/courses/{course}` | 更新課程 | ✅ 本人老師/admin | `CourseController@update` |
| DELETE | `/api/courses/{course}` | 刪除課程（軟刪） | ✅ 本人老師/admin | `CourseController@destroy` |
| GET  | `/api/courses/{course}/meetings` | 會議列表 | 選擇性 | `CourseMeetingController@index` |
| GET  | `/api/courses/{course}/meetings/{meeting}` | 會議詳情 | 選擇性 | `CourseMeetingController@show` |
| POST | `/api/courses/{course}/meetings` | 建立會議（連動 Zoom） | ✅ 本人老師/admin | `CourseMeetingController@store` |
| PUT  | `/api/courses/{course}/meetings/{meeting}` | 更新會議（同步 Zoom） | ✅ 本人老師/admin | `CourseMeetingController@update` |
| DELETE | `/api/courses/{course}/meetings/{meeting}` | 刪除會議（同步 Zoom） | ✅ 本人老師/admin | `CourseMeetingController@destroy` |
| GET  | `/api/courses/{course}/meetings/{meeting}/start-meeting` | 老師開課取 start_url | ✅ 本人老師/admin | `CourseMeetingController@startMeeting` |

> **「選擇性 Token」**：GET 端點未套 `auth:sanctum`，但控制器 / Resource 會以
> `auth('sanctum')->user()` 解析 bearer token 決定回傳內容（例如 `meeting_url` 是否給出）。
> 帶 token → 依身分給；不帶 → 以訪客處理。
> **權限「本人老師/admin」**：老師身分**不以 role 判斷**，而是比對
> `course.teacher.user_id` 與當前登入者；admin 則為 `SUPER_ADMIN` / `ADMIN` 角色。

---

## 5. 註冊流程

### 5.1 一般註冊 `POST /api/register`

請求參數（`FrontendRegisterRequest`）：

| 欄位 | 規則 |
|---|---|
| `name` | required, string, max:255 |
| `email` | required, email, unique:users |
| `phone` | required, 台灣手機 `09XXXXXXXX`, unique:users |
| `password` | required, min:8, confirmed |
| `password_confirmation` | required, min:8 |

流程（`AuthService::register`）：
1. `UserRepository::create` 建立使用者（密碼 `Hash::make`）。
2. 同時發出兩組驗證碼：
   - `VerificationService::issue('sms', phone)`
   - `VerificationService::issue('email', email)`
3. **不發 Token**，回傳 `{ user_id, message }`。使用者需先完成驗證才能登入。

> ⚠️ 目前 SMS 實際發送在 `VerificationService::issue()` 內**被註解掉**
> （`// $this->sendSms(...)`），等三竹簡訊服務商申辦完成後再開啟。
> 也就是說註冊時 **Email 驗證碼會真的寄出，SMS 不會**。

### 5.2 第三方註冊 `POST /api/socialRegister`

- `AuthService::socialRegister`：建立 user → 綁定第三方帳號（`SocialMapRepository`）→
  **直接發 Token** 回傳 `{ user, token }`（社群帳號視為已驗證）。

---

## 6. 登入流程 `POST /api/login`

請求參數（`FrontendLoginRequest`，兩種擇一）：

- 帳密：`email` + `password`
- 第三方：`provider`（google/line/facebook/apple）+ `provider_user_id`

流程（`AuthService::login`）：
1. 帳密：`UserRepository::findByEmail` → `Hash::check`，失敗回 **401**。
2. **驗證狀態檢查**：`email_verified_at` 為 null → 回 **403**「帳號尚未完成驗證」。
   - 註：手機驗證判斷（`phone_verified_at`）目前一併註解，待 SMS 上線再開。
3. 成功 → `createToken('auth_token')` 回傳 `{ user, token }`。

> 控制器 `AuthController::login` 特別處理：讓帶 httpCode 的 `HttpResponseException`
> （含 403 未驗證）直接往外拋，其餘例外才包成 401。

---

## 7. 驗證碼 verify / resend

由 `App\Services\VerificationService` 統一處理，核心常數：

- 冷卻 `COOLDOWN_SECONDS = 60`
- 有效期 `EXPIRES_MINUTES = 10`
- 最大錯誤次數 `MAX_ATTEMPTS = 5`

| 端點 | 參數 | 行為 |
|---|---|---|
| `POST /api/verify/sms` | `phone`, `code`(6碼) | 驗證成功回寫 `users.phone_verified_at` |
| `POST /api/verify/email` | `email`, `code`(6碼) | 驗證成功回寫 `users.email_verified_at` |
| `POST /api/verify/resend` | `type`(sms/email), `identifier` | 重新發碼；`identifier` 依 type 驗格式 |

`issue()` 邏輯：冷卻檢查 → 產 6 碼 → 作廢同 (type, identifier) 舊未驗證碼 →
寫入新碼 → 依 type 寄送（email 走 `MailOtpService`，sms 暫註解）。

`verify()` 失敗一律丟 **422** `HttpResponseException`（碼不存在/過期/錯太多次/錯誤）。

---

## 8. SMS 發送設定

### 8.1 設定來源 `config/sms.php`（三竹簡訊）

| config | env | 說明 |
|---|---|---|
| `sms.url` | `SMS_URL` | 三竹 API 網域 |
| `sms.account` | `SMS_ACC` | 帳號 |
| `sms.password` | `SMS_MIMA` | 密碼 |
| `sms.points_warning` | `SMS_POINTS_WARNING` | 點數低於門檻通知 |

### 8.2 `App\Services\SMSService::Send($systemId, $systemName, $phone, $subject, $message)`

流程：黑名單檢查 → 寫入 `sms_send` 紀錄 → `Http::asForm()->post` 打三竹 `/api/mtk/SmSend`
→ 解析純文字回應（`msgid` + `statuscode`）→ 更新紀錄 → 回傳 `APILib` JSON。
回應自身已是 `JsonResponse`（成功/失敗），controller 可直接回傳。

### 8.3 測試 API `POST /api/test/sms`（需 admin token）

- 參數：`phone`（09 開頭 10 碼）、`message`。
- `TestController::sendSms` 以隨機 uuid 當 systemId、固定主旨「測試簡訊」呼叫 `SMSService::Send`。
- **走正式管道**：會做黑名單檢查、寫 DB、扣三竹點數，真的送出。

---

## 9. Email 發送設定

### 9.1 設定來源 `.env`（`config/mail.php`）

預設指向 Sail 內建 **Mailpit**（攔信工具，不會真的寄出）：

```env
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

- 本機測試時，寄出的信可在 **http://localhost:8025**（Mailpit UI）查看。
- 要真的寄出需改成正式 SMTP（Gmail SMTP 需「應用程式密碼」+ 開兩步驟驗證；
  port 587 / tls）。

### 9.2 註冊驗證信 `App\Mail\OtpCodeMail`

- 主旨「您的驗證碼」，內容模板 `resources/views/emails/otp-code.blade.php`。
- 由 `App\Services\MailOtpService::send($email, $code)` →
  `Mail::to($email)->send(new OtpCodeMail($code))`。

### 9.3 測試 API `POST /api/test/mail`（需 admin token）

- 參數：`email`、`subject`、`message`（內容支援 HTML）。
- `TestController::sendMail` 以 `Mail::html($message, ...)` 自訂主旨寄出（不綁固定模板）。

---

## 10. 課程（Course）API

讀取（GET）走 `CourseRepository`（已 eager load 防 N+1），寫入走 `CourseService`。
**不使用 route model binding**：以 `CourseRepository::findById()` 查詢，查無回統一 404
（`CourseController::findCourseOrFail` → `APILib::ErrorReturn('CourseController', '查無此課程', '', 404)`）。

### 10.1 列表 / 詳情（公開，Token 選擇性）

- `index`：`paginate()`，並把已載入 teacher/students 的 course 用 `setRelation` 注入每場
  meeting，讓內嵌的 `CourseMeetingResource` 判斷 `meeting_url` 時不觸發 N+1。
- `show`：同樣注入 course 關聯後輸出 `CourseResource`。

### 10.2 建立 `POST /api/courses`

- 權限：`authorizeCreate(user_teacher_id)` —— admin 可代任何老師；非 admin 則傳入的
  `user_teacher_id` 必須是本人（比對 `UserTeacher.user_id`），否則 403。
- 主要參數（`StoreCourseRequest`）：`user_teacher_id`(required, exists)、`title`(required)，
  其餘皆 nullable：`subtitle / cover_image / language / category / difficulty /
  primary_tags[] / schedule_days[] / schedule_text / outline[] / max_students /
  is_limited_time / limited_until(當 is_limited_time=true 必填) / allow_repeat_enrollment /
  repeat_enrollment_limit / requires_homework_review / goal / status(draft|published|archived)`。
- `CourseService::create` 補 `created_by = auth()->id()`；`ulid` 由 `HasUlid` 自動產生；
  `status` 未帶時 DB 預設 `draft`。

### 10.3 更新 / 刪除（限本人老師或 admin）

- `update`：先 404 檢查 → `authorizeManage`（admin 或本人老師）→ `CourseService::update`
  （補 `updated_by`）。欄位規則見 `UpdateCourseRequest`。
- `destroy`：**軟刪除**（`SoftDeletes`）；關聯 `course_meetings` 由外鍵 `cascadeOnDelete`。

---

## 11. 課程會議（CourseMeeting）API 與 Zoom 串接

> 🚧 **重要：會議相關 API 尚未實際串接 Zoom API。**
> `ZoomService` 程式碼已完成（建立／更新／刪除／取 start_url 皆有實作對 Zoom REST API 的呼叫），
> 但**尚未設定正式 Zoom 憑證、也未經真實 end-to-end 測試**。目前 Service 對 Zoom 失敗
> 採「只記 Log 不中斷」策略，因此即使憑證未設定，會議 CRUD 仍可運作，只是
> `join_url` / `zoom_meeting_id` 會是空的。接手後需：設定 `ZOOM_*` 憑證 → 實際打通並驗證
> 建立／更新／刪除／開課（start_url）整條流程。

所有方法巢狀於 Course，並以 `ensureMeetingBelongsToCourse` 驗證 meeting 確實隸屬該 course
（否則 404，防止「A 課程 + B 課程會議」越權組合）。寫入 / 開課走 `CourseMeetingService`，
由它協調 `CourseMeetingRepository` 與 `ZoomService`。

### 11.1 列表 / 詳情（公開，Token 選擇性）

- `index`：`course->meetings()->latest('start_at')->paginate(15)`，注入 course 關聯供 Resource 判斷連結。

### 11.2 `meeting_url` 回傳規則（重點，`CourseMeetingResource`）

輸出 `meeting_url` 不直接給 DB 的 `join_url`，依「身分 + 時間窗」決定：

1. 未登入 → `null`
2. admin 或該課程本人老師 → `join_url`（**不受時間限制**）
3. 已報名學生 → 僅當 `now ∈ [start_at − student_join_lead_minutes 分鐘, end_at]` 才給，否則 `null`
4. 其他已登入未報名者 → `null`

> Resource 內以 `$request->user('sanctum')` 解析身分（公開端點未套 middleware，
> 必須明指 sanctum guard 才能讀到 token 使用者）。

### 11.3 建立 / 更新 / 刪除（限本人老師或 admin）

參數（`StoreCourseMeetingRequest`）：`title`(nullable，省略時沿用課程名稱)、
`start_at`(required date)、`end_at`(required, after:start_at)、
`status`(nullable, scheduled|started|ended|cancelled)。`course_id` 由路由帶入，不收 body。

- **create**：先建本地記錄（確保即使 Zoom 失敗資料仍落地）→ 呼叫 `ZoomService::createMeeting`
  回填 `join_url` / `zoom_meeting_id`。**Zoom 失敗只記 Log，不中斷**（連結留空待補建）。
- **update**：先更新本地，若已有 `zoom_meeting_id` 才同步 `ZoomService::updateMeeting`（失敗只記 Log）。
- **delete**：先嘗試 `ZoomService::deleteMeeting`（失敗只記 Log）→ 一律軟刪本地記錄。

### 11.4 老師開課 `GET .../start-meeting`

`CourseMeetingService::getStartUrl`：
- 時間窗：`now` 須 ≥ `start_at − teacher_start_lead_hours 小時`，過早回 **422**
  （避開 ZAK token 2 小時過期）。
- `zoom_meeting_id` 為空 → **404**「此會議尚未建立 Zoom 連結」。
- 通過則即時向 `ZoomService::getStartUrl` 換取含 ZAK token 的 `start_url`。

### 11.5 Zoom 設定（`config/zoom.php`）

| config | env | 說明 |
|---|---|---|
| `zoom.account_id` | `ZOOM_ACCOUNT_ID` | Server-to-Server OAuth |
| `zoom.client_id` | `ZOOM_CLIENT_ID` | OAuth Basic |
| `zoom.client_secret` | `ZOOM_CLIENT_SECRET` | OAuth Basic（勿外洩） |
| `zoom.student_join_lead_minutes` | （常數 15） | 學生提前取 join_url 分鐘數 |
| `zoom.teacher_start_lead_hours` | （常數 2） | 老師提前取 start_url 小時數 |

平台持一組 Zoom App 憑證，會議一律由平台帳號代建，**老師不需有 Zoom 帳號**。
`ZoomService` 公開方法：`getAccessToken / createMeeting / updateMeeting / deleteMeeting / getStartUrl`。

---

## 12. 各 API ←→ Controller / Service / Repository / Model / Migration 對照

### 認證 / 驗證

| 層 | 檔案 |
|---|---|
| Controller | `app/Http/Controllers/AuthController.php` |
| Service | `app/Services/AuthService.php`、`app/Services/VerificationService.php` |
| Service（寄送） | `app/Services/MailOtpService.php`、`app/Services/SMSService.php` |
| Repository | `app/Repositories/UserRepository.php`、`VerificationCodeRepository.php`、`SocialMapRepository.php` |
| Model | `app/Models/User.php`、`app/Models/VerificationCode.php` |
| FormRequest | `app/Http/Requests/Auth/`（Frontend{Login,Register,SocialRegister}Request、Verify{Sms,Email}Request、ResendCodeRequest） |
| Enum | `app/Enums/VerificationTypeEnum.php`(sms/email)、`app/Enums/RolesEnum.php` |
| Mail | `app/Mail/OtpCodeMail.php` + `resources/views/emails/otp-code.blade.php` |
| Swagger | `app/Docs/Auth/`（LoginDoc、RegisterDoc、SocialRegisterDoc、VerifyDoc、ResendDoc） |
| Migration | `0001_01_01_000000_create_users_table.php`、`2024_06_03_154526_create_personal_access_tokens_table.php`、`2026_04_25_145703_update_users_password_nullable.php`、`2026_06_28_160000_add_phone_to_users_table.php`（phone / phone_verified_at）、`2026_06_28_160100_create_verification_codes_table.php` |

### SMS

| 層 | 檔案 |
|---|---|
| Service | `app/Services/SMSService.php` |
| Repository | `app/Repositories/SMSSendRepository.php`、`SMSBlackListRepository.php` |
| Model | `app/Models/SMSSend.php`、`app/Models/SMSBlackList.php` |
| Config | `config/sms.php` |
| Migration | `2026_06_28_151109_create_sms_send.php`、`2026_06_28_151547_create_sms_black_list.php` |

### 測試用 SMS / Mail API

| 層 | 檔案 |
|---|---|
| Controller | `app/Http/Controllers/TestController.php` |
| FormRequest | `app/Http/Requests/Test/SendSmsRequest.php`、`SendMailRequest.php`（`authorize()` 限 admin / super admin） |
| Swagger | `app/Docs/Test/SendSmsDoc.php`、`SendMailDoc.php` |
| Test | `tests/Feature/TestNotificationApiTest.php` |

### 課程（Course）

| 層 | 檔案 |
|---|---|
| Controller | `app/Http/Controllers/CourseController.php` |
| Service | `app/Services/CourseService.php` |
| Repository | `app/Repositories/CourseRepository.php` |
| Model | `app/Models/Course.php`、`UserTeacher.php`、`UserStudent.php` |
| Resource | `app/Http/Resources/CourseResource.php` |
| FormRequest | `app/Http/Requests/Course/StoreCourseRequest.php`、`UpdateCourseRequest.php` |
| Enum | `app/Enums/Course{Status,Category,Difficulty,Language,PrimaryTag,ScheduleDay}Enum.php` |
| Swagger | `app/Docs/Course/CourseDoc.php` |
| Migration | `2026_04_06_000001_create_user_teacher_and_courses_tables.php`（user_teacher / courses / user_student / course_user_student）、`2026_06_06_110100_drop_meeting_url_from_courses_table.php` |

### 課程會議（CourseMeeting）/ Zoom

| 層 | 檔案 |
|---|---|
| Controller | `app/Http/Controllers/CourseMeetingController.php` |
| Service | `app/Services/CourseMeetingService.php`、`app/Services/ZoomService.php` |
| Repository | `app/Repositories/CourseMeetingRepository.php` |
| Model | `app/Models/CourseMeeting.php` |
| Resource | `app/Http/Resources/CourseMeetingResource.php`（`meeting_url` 身分/時間窗邏輯） |
| FormRequest | `app/Http/Requests/CourseMeeting/StoreCourseMeetingRequest.php`、`UpdateCourseMeetingRequest.php` |
| Enum | `app/Enums/CourseMeetingStatusEnum.php` |
| Config | `config/zoom.php` |
| Swagger | `app/Docs/CourseMeeting/CourseMeetingDoc.php` |
| Migration | `2026_06_06_110000_create_course_meetings_table.php` |

---

## 13. 資料表速覽

- **users**：新增 `phone`(nullable, unique)、`phone_verified_at`。原有 `email_verified_at`。
- **verification_codes**：`type`(sms/email)、`identifier`、`code`(6)、`expires_at`、
  `verified_at`、`attempts`，索引 `(type, identifier)`。
- **sms_send**：uuid 主鍵，發送紀錄（phone/subject/content/request_json/response_json/
  cost/status…），含 softDeletes。
- **sms_black_list**：uuid 主鍵 + `phone`，黑名單。
- **personal_access_tokens**：Sanctum token 表。
- **user_teacher**：老師 profile（`user_id`、`display_name`、`expertise_tags`…），softDeletes。
- **user_student**：學生 profile（`user_id`、就學/語言程度等欄位、`advisor_teacher_id`），softDeletes。
- **courses**：課程主檔（`user_teacher_id`、`title`、狀態 / 排程 / 報名規則…），softDeletes。
  原 `meeting_url` 欄位已由 `drop_meeting_url_from_courses_table` 移除（改放會議表）。
- **course_meetings**：每場會議（`course_id`、`start_at`/`end_at`、`zoom_meeting_id`、
  `join_url`、`status`），索引 `(course_id, start_at)`，softDeletes，course 刪除時 cascade。
- **course_user_student**：課程 ↔ 學生報名樞紐（`status`/`enrolled_at`/`ended_at`/`notes`），
  `(course_id, user_student_id)` 唯一。

---

## 14. Swagger / API 文件

- 定義以 OpenAPI attributes 寫在 `app/Docs/`（與 controller 分離）。
- 安全機制：`app/Docs/security.php` 定義 `Authorization`（apiKey, header）；
  受保護端點在 Doc 加 `security: [['Authorization' => []]]`。
- 修改 / 新增 API 後**務必重產**：`./vendor/bin/sail artisan l5-swagger:generate`，
  與程式碼**同一個 commit** 提交。
- 產出檔：`storage/api-docs/api-docs.json`；UI 路由預設 `/api/documentation`。

---

## 15. 接手注意事項（TODO）

1. **SMS 尚未上線**：`VerificationService::issue()` 與 `AuthService::loginWithEmail()`
   內的簡訊相關程式碼皆已註解，待三竹簡訊服務商申辦完成後開啟，並設定 `SMS_*` env。
2. **登入未驗證判斷**：目前僅檢查 `email_verified_at`；SMS 上線後需把
   `phone_verified_at` 的判斷一併打開（`AuthService::loginWithEmail`）。
3. **會議 API 尚未實際串接 Zoom（最優先）**：`ZoomService` 程式碼已完成，但**未設定正式
   憑證、未經真實 end-to-end 測試**。需設定 `ZOOM_ACCOUNT_ID` / `ZOOM_CLIENT_ID` /
   `ZOOM_CLIENT_SECRET`，再實際打通並驗證建立／更新／刪除／開課整條流程。
   注意 Zoom 操作失敗時**只記 Log 不中斷**（`CourseMeetingService`），所以憑證未設定時
   會議 CRUD 仍會成功、但 `join_url` / `zoom_meeting_id` 為空——排查先看 Log。
4. **開課時間窗為設定值**：`getStartUrl` 的錯誤訊息寫死「上課前 2 小時內」，實際門檻吃
   `config('zoom.teacher_start_lead_hours')`；若調整設定值，記得一併改訊息文案。
