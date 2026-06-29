# Zoom 會議串接 + Courses / CourseMeetings CRUD API 設計文件

**日期**：2026-05-30  
**更新**：2026-06-06  
**狀態**：待實作

---

## 背景與目標

課程平台需要讓老師透過 Zoom 進行線上教學。本期目標：

1. 建立 `courses` 表的 CRUD API（課程**基本資料**，供前端及後台共用）
2. 將「上課會議／連結」**獨立成 `course_meetings`** 資源，一門課對多場會議（one-to-many），各自 CRUD API
3. 串接 Zoom Server-to-Server OAuth，建立**每一場會議**時自動產生 Zoom 會議連結
4. 讀取會議連結時依**選擇性帶入的 Sanctum token** 判斷身分 + **上課時間**回傳對應 URL：
   - **已報名學生** → `start_at` 前 15 分鐘 ~ `end_at` 之間才取得 `join_url`
   - **該課程老師（本人）／admin** → `join_url` 不受時間限制；`start_url` 透過「開課」按鈕在 `start_at` 前 2 小時內即時取得
   - **未登入** → 可瀏覽課程／會議基本資訊，但不含任何 meeting URL

---

## 領域模型

```
Course (課程基本資料) 1 ──< CourseMeeting (上課會議/連結) >── Zoom Meeting
```

- `Course`：課程 metadata（標題、分類、難度、排程說明、報名規則…），**不再直接持有會議連結**
- `CourseMeeting`：單一場次，持有 `start_at` / `end_at` / `zoom_meeting_id` / `join_url`，並負責時間判斷

---

## Zoom 整合方式

### 驗證：Server-to-Server OAuth

- 平台持有一組 Zoom App 憑證（Account ID、Client ID、Client Secret）
- 呼叫 `https://zoom.us/oauth/token` 取得 access token
- Token 有效期 60 分鐘，存入 Laravel Cache，快取 55 分鐘（留 5 分鐘緩衝）
- 每次呼叫 Zoom API 前先讀取快取，過期才重新取

### 設定

`.env` 新增：
```
ZOOM_ACCOUNT_ID=
ZOOM_CLIENT_ID=
ZOOM_CLIENT_SECRET=
```

`config/zoom.php`（新增）：
```php
'account_id'    => env('ZOOM_ACCOUNT_ID'),
'client_id'     => env('ZOOM_CLIENT_ID'),
'client_secret' => env('ZOOM_CLIENT_SECRET'),
'token_url'     => 'https://zoom.us/oauth/token',
'api_base_url'  => 'https://api.zoom.us/v2',

// 連結開放時間窗（分鐘 / 小時）
'student_join_lead_minutes' => 15,   // 學生：上課前 15 分鐘起可取 join_url
'teacher_start_lead_hours'  => 2,    // 老師：上課前 2 小時內可取 start_url（避開 ZAK 2 小時過期）
```

### Host 機制

- 會議由平台的 Zoom Pro 帳號建立（`POST /v2/users/me/meetings`）
- 老師**不需要**擁有 Zoom 帳號，也不需要加入平台的 Zoom 組織
- 每一場 `CourseMeeting` 建立後儲存：
  - `zoom_meeting_id` — 用於後續 API 呼叫（取 `start_url`、更新、刪除、查報表）
  - `join_url` — 永久有效，給學生
- `start_url` 含 ZAK token，有效期 2 小時，**不存入資料庫**，由老師點擊開課按鈕時即時產生

### 會議建立邏輯

- Zoom API：`POST /v2/users/me/meetings`
- `type: 2`（預約會議），帶入 `start_time`（= `start_at`）、`duration`（= `end_at - start_at` 分鐘）、`timezone`
- 回傳的 `join_url` 存入 `course_meetings.join_url`
- 回傳的 `id`（meeting ID）存入 `course_meetings.zoom_meeting_id`

---

## 資料庫變更

### 新增 `course_meetings` 表

```php
Schema::create('course_meetings', function (Blueprint $table) {
    $table->id();
    $table->ulid();
    $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
    $table->string('title')->nullable();          // 預設沿用課程名稱
    $table->dateTime('start_at');                 // 這一場上課開始
    $table->dateTime('end_at');                   // 這一場上課結束
    $table->string('zoom_meeting_id')->nullable();
    $table->string('join_url')->nullable();       // 學生用，永久有效
    $table->string('status', 30)->default('scheduled'); // scheduled/started/ended/cancelled
    $table->unsignedBigInteger('created_by')->nullable();
    $table->unsignedBigInteger('updated_by')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->index(['course_id', 'start_at']);
});
```

### 移除 `courses.meeting_url`

原 `courses` 表的 `meeting_url` 欄位移至 `course_meetings`，以 migration 移除：

```php
Schema::table('courses', function (Blueprint $table) {
    $table->dropColumn('meeting_url');
});
```

> `courses` 表**不**新增 `zoom_meeting_id`（先前 rollback 的 migration 不再需要）。  
> `user_teacher` 表**不需要**新增 `zoom_email` 欄位。

---

## API 設計

### Course 端點（課程基本資料）

| Method | Path | 說明 | 權限 |
|--------|------|------|------|
| GET | `/api/courses` | 列出課程 | 公開（token 選擇性） |
| GET | `/api/courses/{course}` | 課程詳情（含 meetings 列表） | 公開（token 選擇性） |
| POST | `/api/courses` | 建立課程 | `teacher` 或 `admin` |
| PUT | `/api/courses/{course}` | 更新課程 | 本人 teacher 或 `admin` |
| DELETE | `/api/courses/{course}` | 刪除課程（soft delete，連帶會議） | 本人 teacher 或 `admin` |

### CourseMeeting 端點（會議／連結，巢狀）

| Method | Path | 說明 | 權限 |
|--------|------|------|------|
| GET | `/api/courses/{course}/meetings` | 列出該課程會議 | 公開（token 選擇性） |
| GET | `/api/courses/{course}/meetings/{meeting}` | 會議詳情 | 公開（token 選擇性） |
| POST | `/api/courses/{course}/meetings` | 建立會議（呼叫 Zoom 產生連結） | 本人 teacher 或 `admin` |
| PUT | `/api/courses/{course}/meetings/{meeting}` | 更新會議（同步 Zoom） | 本人 teacher 或 `admin` |
| DELETE | `/api/courses/{course}/meetings/{meeting}` | 刪除會議（同步刪除 Zoom 會議） | 本人 teacher 或 `admin` |
| GET | `/api/courses/{course}/meetings/{meeting}/start-meeting` | 老師取得即時 `start_url` | 本人 teacher 或 `admin` |

### 連結回傳規則（核心）

GET 端點走**選擇性** Sanctum 驗證（帶 token 才解析身分，不帶仍可讀取）。每一場會議的 `meeting_url` 欄位依「身分 + 當前時間」決定：

| 身分 | `meeting_url`（= `join_url`）回傳條件 |
|------|--------------------------------------|
| 未登入 | 一律 `null` |
| 已報名學生 | 僅 `now ∈ [start_at − 15min, end_at]` 時回傳 `join_url`，否則 `null` |
| 該課程老師（本人）／admin | 一律回傳 `join_url`（不受時間限制） |
| 其他已登入未報名者 | 一律 `null` |

> **列表端點絕不即時產生 `start_url`**：每場產生 `start_url` 都需呼叫一次 Zoom API，且 `start_url` 僅 2 小時效期。`start_url` 一律僅透過 `/start-meeting` 取得。

### `GET .../meetings/{meeting}/start-meeting` 說明

- 由前台會議詳情頁的「開課」按鈕觸發
- 僅限該課程的 teacher（本人）或 admin，否則 403
- 時間限制：僅 `now ∈ [start_at − 2hr, end_at]` 可取得；過早回傳 422（訊息：尚未開放，請於上課前 2 小時內開課）
- `zoom_meeting_id` 為空 → 404
- 通過後呼叫 `ZoomService::getStartUrl(zoom_meeting_id)` 即時取得 `start_url`（含 ZAK token，2 小時有效）

### 請求參數（StoreCourseRequest）

| 欄位 | 類型 | 必填 | 說明 |
|------|------|------|------|
| `user_teacher_id` | integer | 是 | 授課老師 ID |
| `title` | string(255) | 是 | 課程名稱 |
| `subtitle` | string(255) | 否 | 副標題 |
| `cover_image` | string(255) | 否 | 封面圖片路徑或 URL |
| `language` | string(50) | 否 | 語言（對應 CourseLanguageEnum） |
| `category` | string(100) | 否 | 分類（對應 CourseCategoryEnum） |
| `difficulty` | string(50) | 否 | 難度（對應 CourseDifficultyEnum） |
| `primary_tags` | array | 否 | 主要標籤 |
| `schedule_days` | array | 否 | 上課日 |
| `schedule_text` | string | 否 | 上課時間說明 |
| `max_students` | integer | 否 | 人數上限 |
| `is_limited_time` | boolean | 否 | 是否限時 |
| `limited_until` | datetime | 否 | 截止時間（is_limited_time=true 時必填） |
| `allow_repeat_enrollment` | boolean | 否 | 允許重複報名 |
| `repeat_enrollment_limit` | integer | 否 | 重複報名上限次數 |
| `requires_homework_review` | boolean | 否 | 需要作業審核 |
| `goal` | text | 否 | 課程目標 |
| `outline` | array | 否 | 課程大綱 |
| `status` | string | 否 | draft/published/archived（預設 draft） |

### 請求參數（StoreCourseMeetingRequest）

| 欄位 | 類型 | 必填 | 說明 |
|------|------|------|------|
| `title` | string(255) | 否 | 會議標題（空則沿用課程名稱） |
| `start_at` | datetime | 是 | 上課開始時間 |
| `end_at` | datetime | 是 | 上課結束時間（須晚於 `start_at`） |
| `status` | string | 否 | scheduled/started/ended/cancelled（預設 scheduled） |

> `course_id` 由路由參數 `{course}` 取得，不放 body。

### Response 格式

**Course 詳情**（延續 `APILib::SuccessReturn`）：

```json
{
  "message": "success",
  "data": {
    "id": 1,
    "ulid": "01HQZABC...",
    "title": "日文初級班",
    "subtitle": null,
    "status": "published",
    "language": "ja",
    "category": "language",
    "difficulty": "beginner",
    "teacher": { "id": 1, "display_name": "王老師" },
    "max_students": 20,
    "meetings": [
      {
        "id": 10,
        "ulid": "01HQZDEF...",
        "title": "第 1 週 五十音",
        "start_at": "2026-06-10T19:00:00.000000Z",
        "end_at": "2026-06-10T21:00:00.000000Z",
        "status": "scheduled",
        "meeting_url": "https://zoom.us/j/123456789"
      }
    ],
    "created_at": "2026-05-30T00:00:00.000000Z",
    "updated_at": "2026-05-30T00:00:00.000000Z"
  }
}
```

> 各會議的 `meeting_url` 依「連結回傳規則」決定；老師的 `start_url` 不在此，需呼叫 `/start-meeting`。

---

## 架構設計

```
                 API Controller  /  Filament Resource
                          ↓
   ┌──────────────────────┴──────────────────────┐
   CourseService                       CourseMeetingService ──→ ZoomService ──→ Zoom REST API
        ↓                                     ↓
   CourseRepository                  CourseMeetingRepository
        ↓                                     ↓
     Course Model                       CourseMeeting Model
```

> Repository 沿用專案既有基底（`Repository.php` / `RepositoryInterface.php` / `RepositoryTrait.php`），比照 `UserRepository` / `SocialMapRepository` 寫法。

### CourseMeetingService::create() 流程

```
1. CourseMeetingRepository::create(course, data)   → 建立 CourseMeeting 記錄
2. ZoomService::createMeeting(topic, start_at, duration)
     → 取得/快取 Zoom access token
     → POST /v2/users/me/meetings (type:2, start_time, duration)
     → 回傳 { join_url, meeting_id }
3. CourseMeetingRepository::updateMeetingInfo(meeting, join_url, meeting_id)
4. 回傳 CourseMeetingResource(meeting)
```

> 若 Zoom API 失敗，記錄 Log，會議記錄仍成功建立，`join_url` 與 `zoom_meeting_id` 為 null（之後可用 PUT 或重新觸發補建）。

### ZoomService 介面

```php
public function getAccessToken(): string                                              // 快取管理
public function createMeeting(string $topic, \DateTimeInterface $startAt, int $durationMinutes): array  // ['join_url' => ..., 'meeting_id' => ...]
public function updateMeeting(string $meetingId, string $topic, \DateTimeInterface $startAt, int $durationMinutes): void
public function deleteMeeting(string $meetingId): void
public function getStartUrl(string $meetingId): string                                // 即時取得 start_url（含 ZAK token）
```

### CourseMeetingResource 的 meeting_url 解析

`CourseMeetingResource::toArray()` 透過 `$request->user()`（Sanctum 選擇性驗證）+ 當前時間判斷：

```
$user = $request->user();           // 未登入為 null
$now  = now();
$lead = config('zoom.student_join_lead_minutes');   // 15

預設 meeting_url = null

1. 未登入                                  → null
2. admin 或 該課程老師（teacher.user_id === $user->id）
                                           → join_url（不受時間限制）
3. 已報名學生（course.students 含該 user 的 student profile）
     且 now 介於 [start_at − $lead 分鐘, end_at]   → join_url
     否則                                          → null
4. 其他已登入未報名者                        → null
```

> 列表端點需 eager load `course.teacher`、`course.students`（或以 `whereHas` 預先標記是否報名），避免 N+1。

---

## 權限規則

| 操作 | 條件 |
|------|------|
| 讀取 Course / Meeting (GET) | 公開，不需登入；選擇性帶 token 解析身分，決定 `meeting_url` |
| 建立 Course (POST) | Sanctum token + `teacher` 或 `admin` |
| 更新 / 刪除 Course | Sanctum token + 本人 teacher（`user_teacher.user_id` 符合）或 `admin` |
| 建立 / 更新 / 刪除 Meeting | Sanctum token + 該課程本人 teacher 或 `admin` |
| 取得 start_url (GET /start-meeting) | Sanctum token + 該課程本人 teacher 或 `admin`，且在 `[start_at − 2hr, end_at]` 時間窗內 |

> Filament 後台不走 API 權限 middleware，直接呼叫 Service，由後台自身的 Filament Shield 管控。

---

## 新增檔案清單

| 類型 | 路徑 |
|------|------|
| Config | `config/zoom.php` |
| Migration | 建立 `course_meetings` 表 |
| Migration | 移除 `courses.meeting_url` |
| Model | `app/Models/CourseMeeting.php` |
| Enum | `app/Enums/CourseMeetingStatusEnum.php` |
| Service | `app/Services/ZoomService.php` |
| Service | `app/Services/CourseService.php` |
| Service | `app/Services/CourseMeetingService.php` |
| Repository | `app/Repositories/CourseRepository.php` |
| Repository | `app/Repositories/CourseMeetingRepository.php` |
| Controller | `app/Http/Controllers/CourseController.php` |
| Controller | `app/Http/Controllers/CourseMeetingController.php` |
| Request | `app/Http/Requests/Course/StoreCourseRequest.php` |
| Request | `app/Http/Requests/Course/UpdateCourseRequest.php` |
| Request | `app/Http/Requests/CourseMeeting/StoreCourseMeetingRequest.php` |
| Request | `app/Http/Requests/CourseMeeting/UpdateCourseMeetingRequest.php` |
| Resource | `app/Http/Resources/CourseResource.php` |
| Resource | `app/Http/Resources/CourseMeetingResource.php` |
| Swagger Doc | `app/Docs/Course/*.php`、`app/Docs/CourseMeeting/*.php`（依現有 Doc 慣例，與 API 同 commit） |

### 修改檔案

| 路徑 | 變更說明 |
|------|------|
| `routes/api.php` | 新增 courses 與巢狀 meetings 路由群組。GET **不套用** `auth:sanctum`，控制器內以 `auth('sanctum')->user()` 取選擇性身分；POST/PUT/DELETE、start-meeting 套用 `auth:sanctum` |
| `.env.example` | 新增 ZOOM_ 環境變數 |
| `app/Models/Course.php` | 新增 `meetings(): HasMany` 關聯 |
| `app/Filament/Resources/Courses/CourseResource.php` | 課程建立/更新改呼叫 `CourseService`；新增 CourseMeeting RelationManager 管理會議（呼叫 `CourseMeetingService`） |

---

## 錯誤處理

| 情境 | 行為 |
|------|------|
| Zoom API 呼叫失敗（建立會議） | 記錄 Log，會議記錄仍建立，`join_url` 與 `zoom_meeting_id` 為 null |
| `zoom_meeting_id` 為空時呼叫 start-meeting | 404 |
| start-meeting 過早呼叫（距 `start_at` > 2 小時） | 422（尚未開放） |
| `end_at` 早於或等於 `start_at` | 422 驗證錯誤 |
| `user_teacher_id` 不存在 | 422 驗證錯誤 |
| 無操作權限 | 403 |

---

## 本期範圍外（留給後續）

- 學員上課簽到 / 出席紀錄（Zoom Webhook：`meeting.participant_joined`、`meeting.participant_left`）
- 依 `schedule_days` 自動批次產生多場 `course_meetings`（本期改為手動／逐場建立）
- 可靠身份比對：使用 Zoom Registrant 機制，每位學員取得專屬 join_url
- Cloud Recording 自動儲存與播放
- Zoom Webhook 事件處理（meeting.ended、recording.completed）
