# Merchant 訂閱付費功能指南

> **更新日期**：2026-02-13
> **狀態**：Phase 1 實作中

---

## 概述

推薦服務（Widget API）採訂閱付費機制。Merchant **必須訂閱方案才能使用服務**（無免費方案）。提供 Starter/Growth/Scale 三種方案，按月或按年付費，獲得對應的商品數和 API 呼叫次數配額。

**管理員可在 Filament 後台手動贈送訂閱**（例如免費試用、合作夥伴優惠），贈送的訂閱跳過付款流程直接啟用。

### 方案定義

| 方案 | Starter | Growth | Scale |
|------|---------|--------|-------|
| 月費 | NT$2,000 | NT$5,000 | NT$12,000+ |
| 商品數 | 5,000 | 20,000 | 100,000+ |
| 每月推薦次數 | 100K | 500K | 2M+ |

> 所有方案配置皆可透過 Filament 後台 `SubscriptionPlanResource` 調整。

---

## 架構決策

### 不走現有購物車結帳流程

現有 CartService（700+ 行折扣邏輯）和 OrderService.paidOrder()（點數發放、產品所有權附加）面向 B2C 電子書/課程設計，硬塞訂閱只會增加複雜度。改為：
- 獨立的訂閱訂單流程（`SubscriptionOrder`）
- 復用 ECPay SDK、`PaymentLog` 表、`OrderService::generateOrderNumber()`

### 付款入口

Merchant 自助前台（獨立 Inertia Vue 頁面），讓 Merchant 登入後選方案付款。

### 分階段實作

- **單次結帳付款**（monthly / yearly）← 目前實作
- **綁定信用卡自動扣款** ← 未來 Phase 2

---

## 資料模型

### subscription_plans（方案定義）

| 欄位 | 類型 | 說明 |
|------|------|------|
| id | bigint | PK |
| name | string | 方案名稱 |
| slug | string, unique | URL slug |
| description | text, nullable | 方案描述 |
| monthly_price | unsigned int | 月費 (NT$) |
| yearly_price | unsigned int, nullable | 年費 (NT$) |
| product_limit | unsigned int | 商品數上限 |
| monthly_api_limit | unsigned int | 每月 API 呼叫上限 |
| features | json, nullable | 額外功能描述 |
| sort_order | unsigned smallint | 排序 |
| is_active | boolean | 是否上架 |

### merchant_subscriptions（商戶訂閱記錄）

| 欄位 | 類型 | 說明 |
|------|------|------|
| id | bigint | PK |
| merchant_id | FK → merchants | |
| subscription_plan_id | FK → subscription_plans | |
| billing_cycle | string | monthly / yearly |
| price | unsigned int | 實際付款金額 |
| status | string | pending / active / past_due / cancelled / expired |
| starts_at | timestamp | 生效時間 |
| expires_at | timestamp | 到期時間 |
| cancelled_at | timestamp, nullable | 取消時間 |

### subscription_orders（訂閱付款訂單）

| 欄位 | 類型 | 說明 |
|------|------|------|
| id | bigint | PK |
| number | string(10), unique | 訂單編號 |
| merchant_id | FK → merchants | |
| merchant_subscription_id | FK → merchant_subscriptions | |
| subscription_plan_id | FK → subscription_plans | |
| billing_cycle | string | |
| amount | unsigned int | 付款金額 |
| payment_status | tinyint | PaymentStatusEnum |
| payment_status_message | string, nullable | |
| payment_time | datetime, nullable | |

---

## 核心流程

### 1. Merchant 自助付款

```
定價頁 (/subscription/plans)
  → 選方案 + 月繳/年繳
  → 結帳頁 (/subscription/checkout)
  → SubscriptionService::subscribe() 建立 pending 訂閱 + 訂單
  → ECPaySubscriptionPaymentService::pay() 跳轉綠界
  → 付款成功回調
  → SubscriptionService::activateSubscription()
  → 訂閱 Active、Merchant 額度更新
  → 感謝頁 (/subscription/thanks)
```

### 2. 管理員贈送訂閱

```
Filament 後台 → MerchantResource → 「贈送訂閱」Action
  → 選方案 + 週期
  → SubscriptionService::grantSubscription()
  → 直接建立 Active 訂閱 + 更新 Merchant 額度
```

### 3. 配額管控

- `CheckMerchantApiQuota` middleware 在每次 Widget API 呼叫時檢查
- 無訂閱 → 403 `no_active_subscription`
- 超額 → 429 `quota_exceeded`
- Redis 計數器 `merchant:{id}:api_calls:YYYY-MM`

### 4. 到期排程

- `subscriptions:expire` artisan command，每日排程
- 過期訂閱 → status=expired、Merchant product_limit 歸零

---

## 實作檢核清單

### Phase 1：資料模型與核心業務

- [ ] Enum: SubscriptionStatus, BillingCycle
- [ ] Migration: subscription_plans, merchant_subscriptions, subscription_orders
- [ ] Model + Factory + Seeder
- [ ] SubscriptionService (subscribe, activate, grant, cancel, expire)
- [ ] Migration 執行成功 + Seeder 建立 3 個方案

### Phase 2：ECPay 付款整合

- [ ] ECPayBase Trait（提取共用邏輯）
- [ ] ECPaySubscriptionPaymentService
- [ ] 付款回調路由 + Controller
- [ ] PaymentLog 記錄 + 既有功能不受影響

### Phase 3：Merchant 自助前台

- [ ] SubscriptionController (plans, checkout, subscribe, thanks, manage)
- [ ] Vue 頁面：Plans, Checkout, Thanks, Manage
- [ ] 完整付款流程測試

### Phase 4：Filament 後台管理

- [ ] SubscriptionPlanResource CRUD
- [ ] MerchantSubscriptionResource 列表
- [ ] MerchantResource「贈送訂閱」Action
- [ ] MerchantResource 表格擴充（方案名稱、到期日、用量）

### Phase 5：配額管控與到期排程

- [ ] CheckMerchantApiQuota middleware
- [ ] ExpireSubscriptionsCommand + 每日排程
- [ ] 無訂閱攔截 (403) + 超額攔截 (429)

### Phase 6：測試

- [ ] SubscriptionServiceTest
- [ ] SubscriptionPaymentTest
- [ ] CheckMerchantApiQuotaTest
- [ ] Filament Resource Tests

---

## 未來：Phase 2 自動扣款

ECPay 定期定額需額外參數：
```
PeriodAmount, PeriodType(M/Y), Frequency(1), ExecTimes(99)
PeriodReturnURL → 每期扣款回調
```

需新增：
- `merchant_payment_tokens` 表 — ECPay TokenValue
- `subscription_payment_histories` 表 — 每期扣款記錄
- 扣款失敗 → status=past_due + 通知
- 取消定期定額 API

---

## 關鍵檔案

| 用途 | 檔案路徑 |
|------|---------|
| ECPay 參考範本 | `app/Services/Payments/ECPayPaymentService.php` |
| 訂單號碼產生 | `app/Services/Orders/OrderService.php` |
| Merchant Model | `app/Models/Merchant.php` |
| API Log Middleware | `app/Http/Middleware/LogMerchantApiCall.php` |
| Merchant Filament | `app/Filament/Resources/Merchant/MerchantResource.php` |
| Widget 路由 | `routes/api.php` |
| Payment Provider | `app/Providers/PaymentServiceProvider.php` |
| PaymentLog Model | `app/Models/PaymentLog.php` |
| 付款回調範本 | `app/Http/Controllers/Platform/OrderController.php` |
