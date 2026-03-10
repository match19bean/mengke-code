# AWS Production Ops Guideline

本文件定義本專案在 AWS 正式環境的操作基準，供團隊與 agent 共用。

## 1) 預設環境

- 預設帳號 profile：`unlocking`
- 預設區域：`ap-northeast-1`
- 執行前先確認身分：

```bash
export AWS_PROFILE=unlocking
export AWS_REGION=ap-northeast-1
aws sts get-caller-identity
```

## 2) 規劃與查證原則

- 規劃/查證優先使用 AWS Knowledge MCP：
  - 文件與最新做法：`aws___search_documentation`
  - 區域可用性：`aws___get_regional_availability`
  - AWS 官方文件抓取：`aws___read_documentation`
- 涉及正式機成本、網路、安全群組、備份保留策略時，先列出「預設值 + 驗證項目」再執行。

## 3) 命名與標籤

正式環境資源必須有一致標籤（至少）：

- `Environment=production`
- `Service=<service-name>`
- `Backup=<policy-name>`
- `Name=<resource-name>`

建議命名：

- Security Group：`<service>-sg`
- Backup Vault：`vault-<service>-prod`
- Backup Plan：`plan-<service>-<type>-daily`
- EventBridge Rule：`rule-<service>-<event>`
- SNS Topic：`sns-<service>-<purpose>`

## 4) 網路與安全基準

- 服務型資料元件（如 Qdrant）放 Private Subnet，不配置 Public IP。
- Security Group 採最小權限：
  - 僅允許必要來源 SG 與必要埠（例如 `tcp/6333`）。
  - SSH 僅允許 bastion SG（或僅用 SSM）。
- 禁止為單機正式服務新增 Auto Scaling（除非有額外 HA 設計核准）。

## 5) Qdrant 單機正式基準

- EC2：`t3.small`（依需求調整）
- 資料盤：獨立 EBS `gp3`（建議 30GB 起）
- 掛載點：`/var/lib/qdrant`
- 容器版本固定（避免 `latest` 漂移）：

```bash
docker run -d --name qdrant \
  -p 6333:6333 \
  -v /var/lib/qdrant:/qdrant/storage \
  --restart unless-stopped \
  qdrant/qdrant:v1.16.3
```

## 6) 備份與告警基準

- 優先使用 AWS Backup 管理 EBS snapshot。
- 建議排程：每日 `03:30 JST`（`cron(30 18 * * ? *)`）。
- 建議保留：14 天（可依合規調整）。
- 以 tag selection 選取備份目標，避免誤備份整個帳號資源。
- EventBridge 監控 `Backup Job State Change` 的：
  - `FAILED`
  - `ABORTED`
  - `EXPIRED`
- 通知推送至 SNS，再轉送 Slack（Amazon Q Developer / AWS Chatbot）。

## 7) 變更後必做驗證

- 服務健康檢查（例如 Qdrant `/collections` status）。
- 網路驗證：
  - 允許來源可連線
  - 非允許來源不可連線
- 備份驗證：
  - 至少一次 on-demand backup `COMPLETED`
- 還原演練（建議每季至少一次）：
  - 從 recovery point 還原 volume
  - 掛載測試機驗證資料可讀
  - 記錄 RTO / RPO

## 8) 變更回報格式（建議）

- 資源 ID（EC2/SG/EBS/Vault/Plan/Rule/Topic）
- 主要設定值（instance type、subnet、ingress、retention）
- 驗證結果（健康檢查、備份狀態、通知測試）
- 待辦事項（例如 Email 備援、跨區 copy rule）
