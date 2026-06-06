# Zoom 會議串接 + Courses CRUD API 設計文件

**日期**：2026-05-30  
**更新**：2026-05-31  
**狀態**：待實作

---

## 背景與目標

課程平台需要讓老師透過 Zoom 進行線上教學。本期目標：

1. 建立 `courses` 表的 CRUD API（供前端及後台共用）
2. 串接 Zoom Server-to-Server OAuth，在建立課程時自動產生 Zoom 會議連結
3. 學生使用 `join_url` 加入；老師透過後端即時產生的 `start_url` 成為 Host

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
```

### Host 機制

- 會議由平台的 Zoom Pro 帳號建立（`POST /v2/users/me/meetings`）
- 老師**不需要**擁有 Zoom 帳號，也不需要加入平台的 Zoom 組織
- 建立會議後儲存：
  - `zoom_meeting_id` — 用於後續 API 呼叫（取 `start_url`、查報表）
  - `meeting_url` — 儲存 `join_url`（永久有效，給學生）
- `start_url` 含 ZAK token，有效期 2 小時，**不存入資料庫**，由老師點擊開課按鈕時即時產生

### 會議建立邏輯

- Zoom API：`POST /v2/users/me/meetings`
- `type: 2`（預約會議）
- 回傳的 `join_url` 存入 `courses.meeting_url`
- 回傳的 `id`（meeting ID）存入 `courses.zoom_meeting_id`

---

## 資料庫變更

### `courses` 表新增欄位

```php
$table->string('zoom_meeting_id')->nullable()->after('meeting_url');
```

> `user_teacher` 表**不需要**新增 `zoom_email` 欄位。

---

## API 設計

### 端點

| Method | Path | 說明 | 權限 |
|--------|------|------|------|
| GET | `/api/courses` | 列出課程 | 公開 |
| GET | `/api/courses/{id}` | 課程詳情 | 公開 |
| POST | `/api/courses` | 建立課程 | `teacher` 或 `admin` |
| PUT | `/api/courses/{id}` | 更新課程 | 本人 teacher 或 `admin` |
| DELETE | `/api/courses/{id}` | 刪除課程（soft delete） | 本人 teacher 或 `admin` |
| POST | `/api/courses/{id}/meeting` | 重新產生 Zoom 會議 | `admin` |
| GET | `/api/courses/{id}/start-meeting` | 取得即時 start_url | 本人 teacher 或 `admin` |

### `GET /api/courses/{id}/start-meeting` 說明

- 呼叫 `ZoomService::getStartUrl(zoom_meeting_id)` 即時取得新的 `start_url`
- 若 `zoom_meeting_id` 為空，回傳 404
- 僅限該課程的 teacher 或 admin 呼叫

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

### Response 格式

延續現有 `APILib::SuccessReturn` 格式：

```json
{
  "message": "success",
  "data": {
    "id": 1,
    "ulid": "01HQZABC...",
    "title": "日文初級班",
    "subtitle": null,
    "meeting_url": "https://zoom.us/j/123456789",
    "zoom_meeting_id": "987654321",
    "status": "draft",
    "language": "ja",
    "category": "language",
    "difficulty": "beginner",
    "teacher": {
      "id": 1,
      "display_name": "王老師"
    },
    "max_students": 20,
    "created_at": "2026-05-30T00:00:00.000000Z",
    "updated_at": "2026-05-30T00:00:00.000000Z"
  }
}
```

> `start_url` 不包含在一般 response 中，僅透過 `GET /api/courses/{id}/start-meeting` 取得。

---

## 架構設計

```
API Controller  /  Filament Resource
        ↓
   CourseService          ZoomService
        ↓                      ↓
  CourseRepository      Zoom REST API
        ↓
    Course Model
```

### CourseService::create() 流程

```
1. CourseRepository::create(data)          → 建立 Course 記錄
2. ZoomService::createMeeting(course)
     → 取得/快取 Zoom access token
     → POST /v2/users/me/meetings
     → 回傳 { join_url, meeting_id }
3. CourseRepository::updateMeetingInfo(course, join_url, meeting_id)
4. 回傳 CourseResource(course)
```

> 若 Zoom API 失敗，記錄 Log，課程仍成功建立，`meeting_url` 與 `zoom_meeting_id` 為 null。

### ZoomService 介面

```php
public function createMeeting(Course $course): array          // 回傳 ['join_url' => ..., 'meeting_id' => ...]
public function getStartUrl(string $meetingId): string        // 即時取得 start_url（含 ZAK token）
public function getAccessToken(): string                      // 快取管理
```

---

## 權限規則

| 操作 | 條件 |
|------|------|
| 讀取 (GET) | 公開，不需登入 |
| 建立 (POST) | Sanctum token + `teacher` 或 `admin` 角色 |
| 更新 (PUT) | Sanctum token + 本人 teacher（`user_teacher.user_id` 符合）或 `admin` |
| 刪除 (DELETE) | 同更新 |
| 重新產生會議 (POST /meeting) | Sanctum token + `admin` 角色 |
| 取得 start_url (GET /start-meeting) | Sanctum token + 本人 teacher 或 `admin` |

> Filament 後台不走 API 權限 middleware，直接呼叫 `CourseService`，由後台自身的 Filament Shield 管控。

---

## 新增檔案清單

| 類型 | 路徑 |
|------|------|
| Config | `config/zoom.php` |
| Service | `app/Services/ZoomService.php` |
| Service | `app/Services/CourseService.php` |
| Repository | `app/Repositories/CourseRepository.php` |
| Controller | `app/Http/Controllers/CourseController.php` |
| Request | `app/Http/Requests/Course/StoreCourseRequest.php` |
| Request | `app/Http/Requests/Course/UpdateCourseRequest.php` |
| Resource | `app/Http/Resources/CourseResource.php` |

### 修改檔案

| 路徑 | 變更說明 |
|------|------|
| `routes/api.php` | 新增 courses 路由群組（含 start-meeting） |
| `.env.example` | 新增 ZOOM_ 環境變數 |
| `app/Filament/Resources/Courses/CourseResource.php` | `handleRecordCreation()` 及 `handleRecordUpdate()` 改呼叫 `CourseService::create()` / `CourseService::update()` |

> `database/migrations/xxxx_add_zoom_email_to_user_teacher_table.php` 已移除，不再需要。

---

## 錯誤處理

| 情境 | 行為 |
|------|------|
| Zoom API 呼叫失敗（建立會議） | 記錄 Log，課程仍成功建立，`meeting_url` 與 `zoom_meeting_id` 為 null |
| `zoom_meeting_id` 為空時呼叫 start-meeting | 404 |
| `user_teacher_id` 不存在 | 422 驗證錯誤 |
| 無操作權限 | 403 |

---

## 本期範圍外（留給後續）

- 學員上課簽到 / 出席紀錄（Zoom Webhook：`meeting.participant_joined`、`meeting.participant_left`）
- 可靠身份比對：使用 Zoom Registrant 機制，每位學員取得專屬 join_url
- Cloud Recording 自動儲存與播放
- Zoom Webhook 事件處理（meeting.ended、recording.completed）
