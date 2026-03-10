# IP 鎖定管理功能使用說明

## 📋 功能概述

此功能允許管理員從後台查看並解鎖被 Rate Limiter 鎖定的 IP 位址。

## 🎯 核心特點

### 1. **鎖定機制：鎖 IP（不是鎖帳號）**

- Rate Limiter Key 組成：`component + method + IP 位址`
- 同一 IP 失敗 3 次會被鎖定 24 小時
- 白名單 IP（內網、公司 IP）不受限制

### 2. **記錄嘗試登入的 Email**

- 在登入失敗時，會記錄「該 IP 最後嘗試登入的帳號」
- 儲存在 Cache 中（與 Rate Limiter 相同的過期時間）
- 系統會同步登記鎖定 key，確保後台列表可取得資料

### 3. **後台管理介面**

- 路徑：`/admin/rate-limiters`
- 顯示所有被鎖定的 IP
- 支援搜尋 Email 與 IP
- 可單獨解鎖或批次解鎖

## 🚀 使用方式

### 情境一：同事回報「我的帳號被鎖了」

**步驟：**

1. 登入後台 `/admin`
2. 進入「系統管理」→「IP 鎖定管理」
3. 點擊「依帳號解鎖」按鈕
4. 輸入同事的 Email（例：`user@example.com`）
5. 點擊「確認」

**結果：**

- 系統會找到所有對應該 Email 的被鎖定 IP
- 自動解鎖所有找到的 IP
- 顯示解鎖成功訊息

### 情境二：查看所有被鎖定的 IP

**步驟：**

1. 進入「IP 鎖定管理」
2. 查看列表，包含：
   - 嘗試登入的帳號
   - IP 位址
   - 最後失敗時間
   - 失敗次數
   - 鎖定至
   - 剩餘時間

### 情境三：手動解鎖特定 IP

**步驟：**

1. 在列表中找到要解鎖的 IP
2. 點擊該 IP 右側的「解鎖」按鈕
3. 確認解鎖

### 情境四：批次解鎖多個 IP

**步驟：**

1. 勾選多個要解鎖的 IP
2. 點擊上方的「批次解鎖」按鈕
3. 確認解鎖

## 📊 資料顯示說明

### 列表欄位

| 欄位           | 說明                                     |
| -------------- | ---------------------------------------- |
| 嘗試登入的帳號 | 該 IP 最後嘗試登入的 Email（可搜尋）     |
| IP 位址        | 被鎖定的 IP（可搜尋、複製）              |
| 最後失敗時間   | 最後一次登入失敗的時間                   |
| 失敗次數       | 顯示「當前次數 / 最大次數」（例：3 / 3） |
| 鎖定至         | 鎖定的結束時間                           |
| 剩餘時間       | 還要多久才會自動解鎖                     |

### 自動重新整理

- 列表每 30 秒自動重新整理
- 或點擊「重新整理」按鈕手動刷新

## 🔧 技術細節

### 檔案結構

```
app/
├── Services/
│   └── RateLimiterService.php          # 核心服務（查詢、解鎖）
├── Traits/
│   └── WithRateLimiting.php             # Rate Limiter Trait（已修改）
├── Filament/
│   ├── Pages/Auth/
│   │   └── Login.php                    # 登入頁（記錄 Email）
│   └── Resources/
│       ├── RateLimiterResource.php      # Filament Resource
│       └── RateLimiterResource/Pages/
│           └── ListRateLimiters.php     # 列表頁
```

### 資料儲存

**Cache Keys：**

- Rate Limiter：`{prefix}livewire-rate-limiter:{sha1(component|method|ip)}`
- Metadata：`{prefix}livewire-rate-limiter:{sha1(component|method|ip)}:metadata`
- Key Registry：`rate-limiter-keys`（用於非 Redis 或無法掃描 keys 時的清單）

**Metadata 內容：**

```json
{
  "ip": "192.168.1.100",
  "email": "user@example.com",
  "component": "App\\Filament\\Pages\\Auth\\Login",
  "method": "authenticate",
  "failed_at": "2026-01-22 10:30:45",
  "attempts": 3
}
```

### 設定值

**檔案：** `config/project.php`

```php
'login_max_attempts' => env('LOGIN_MAX_ATTEMPTS', 3),        // 最大嘗試次數
'login_decay_seconds' => env('LOGIN_DECAY_SECONDS', 86400),  // 鎖定時間（秒）
```

**調整方式：** 在 `.env` 檔中設定

```env
LOGIN_MAX_ATTEMPTS=5        # 允許 5 次失敗
LOGIN_DECAY_SECONDS=3600    # 鎖定 1 小時
```

## ⚠️ 注意事項

### 1. **共用 IP 問題**

- 公司、咖啡廳、VPN 等共用 IP 可能誤傷其他使用者
- 建議將公司固定 IP 加入白名單
- 內網網段（`10.0.0.0/8`、`172.16.0.0/12`、`192.168.0.0/16`）預設白名單

**白名單設定：** `config/project.php`

```php
'company_ip' => env('COMPANY_IP', '127.0.0.1, 27.147.28.215'),
```

### 2. **攻擊者換 IP 問題**

- 目前機制無法阻止攻擊者換 IP 繼續攻擊單一帳號
- 如需更嚴格的保護，建議實作「鎖帳號」或「階梯式鎖定」

### 3. **Email 顯示「未知」**

- 若在功能上線前已經被鎖定的 IP，不會有 Email 記錄
- 只有功能上線後新的失敗嘗試才會記錄 Email

## 🔍 疑難排解

### 找不到被鎖定的 IP

**可能原因：**

1. 鎖定時間已過，自動解鎖
2. Cache 被清除
3. Redis 連線問題
4. 非 Redis 環境未記錄 key registry（需由登入流程寫入）

**檢查方式：**

```bash
vendor/bin/sail artisan tinker --execute="
\$service = app(\App\Services\RateLimiterService::class);
\$locked = \$service->getLockedIps();
dump(\$locked);
"
```

### Email 欄位顯示「未知」

**原因：** 該 IP 在功能上線前就被鎖定

**解決：** 等待自動解鎖或手動解鎖後，下次失敗會正確記錄

### 解鎖後還是無法登入

**檢查清單：**

1. ✅ 確認解鎖成功（列表中已消失）
2. ✅ 重新整理頁面後再嘗試
3. ✅ 檢查使用者帳號是否被停用（`active` 欄位）
4. ✅ 檢查密碼是否正確

## 📈 未來擴展建議

### 方案：建立完整登入記錄表

**優點：**

- 完整稽核記錄（成功/失敗）
- 可分析攻擊模式
- 支援歷史查詢
- 可實作「鎖帳號」功能

**參考：** 請參閱原規劃文件中的「方案 3」

---

**實作完成日期：** 2026-01-22  
**實作者：** AI Assistant (Sisyphus)  
**相關 Issue：** #待填寫
