# AWS CLI 權限與 Profile 設定指南（從零開始）

本文件提供同事在新環境（特別是 WSL/Linux）從零完成 AWS CLI 權限與帳號 profile 設定的標準流程。

適用情境：

- 需要在本機使用 `aws` CLI 操作正式環境
- 需要搭配本專案的 MCP（例如 `aws-api` / `aws-knowledge`）
- 需要切換多個 AWS 帳號或角色

---

## 1. 基本原則

- 不使用 root 帳號建立 Access Key。
- 優先使用 IAM Identity Center（SSO）；無法使用時才用 IAM User Access Key。
- 權限採最小必要原則（Least Privilege）。
- 本專案預設：
  - Profile：`unlocking`
  - Region：`ap-northeast-1`

---

## 2. 安裝 AWS CLI v2（WSL / Ubuntu）

```bash
curl "https://awscli.amazonaws.com/awscli-exe-linux-x86_64.zip" -o "awscliv2.zip"
unzip awscliv2.zip
sudo ./aws/install
aws --version
```

預期看到類似：

```text
aws-cli/2.x.x ...
```

---

## 3. 申請/確認權限（先做）

請先向 AWS 管理員申請以下其中一種：

1. SSO Permission Set（建議）
2. IAM User + Programmatic Access（次選）

若你要管理本專案的 Qdrant 正式環境，建議至少涵蓋：

- EC2 / EBS / VPC / Security Group
- AWS Backup（Plan/Vault/Selection/Jobs）
- EventBridge（Rule/Target）
- SNS（Topic/Publish/Subscribe）
- IAM（僅限必要的 `PassRole` 與讀取）
- SSM（連線與 RunCommand）

建議做法：

- 日常使用 ReadOnly 權限
- 執行變更時切換到受控的 Admin/Operator 角色

---

## 4. 設定 Profile（方法 A：SSO，建議）

```bash
aws configure sso --profile unlocking
```

依提示填寫：

- SSO session name：例如 `unlocking-sso`
- SSO start URL：由管理員提供
- SSO region：由管理員提供（常見 `ap-northeast-1` 或 `us-east-1`）
- Account：選擇目標 AWS 帳號
- Role：選擇你被授權的角色
- CLI default region：`ap-northeast-1`
- CLI default output format：`json`

首次登入：

```bash
aws sso login --profile unlocking
```

驗證：

```bash
aws --profile unlocking sts get-caller-identity
```

---

## 5. 設定 Profile（方法 B：Access Key）

若你的組織未啟用 SSO，可用：

```bash
aws configure --profile unlocking
```

輸入：

- AWS Access Key ID
- AWS Secret Access Key
- Default region name：`ap-northeast-1`
- Default output format：`json`

驗證：

```bash
aws --profile unlocking sts get-caller-identity
```

---

## 6. 設定預設切換函式（推薦）

將以下函式加入 `~/.bashrc` 或 `~/.zshrc`：

```bash
awsp () {
  export AWS_PROFILE="$1"
  echo "Switched to $AWS_PROFILE"
  aws sts get-caller-identity --query 'Account' --output text 2>/dev/null || true
}
```

重新載入 shell：

```bash
source ~/.bashrc
```

使用：

```bash
awsp unlocking
aws sts get-caller-identity
```

---

## 7. 驗證目前權限是否足夠

先檢查身分與區域：

```bash
awsp unlocking
aws configure get region
aws sts get-caller-identity
```

再做最小功能驗證（只讀）：

```bash
aws ec2 describe-instances --region ap-northeast-1 --max-items 5
aws backup list-backup-vaults --region ap-northeast-1
aws events list-rules --region ap-northeast-1 --max-items 5
aws sns list-topics --region ap-northeast-1
```

若遇 `AccessDenied`，把完整錯誤回傳給管理員補權限。

---

## 8. 與本專案 Codex MCP 串接

本專案 `.codex/config.toml` 會使用 `AWS_API_MCP_PROFILE_NAME` 與 `AWS_REGION`：

```toml
[mcp_servers.aws-api]
command = "uvx"
args = ["awslabs.aws-api-mcp-server@latest"]
cwd = "."
env = { AWS_API_MCP_PROFILE_NAME = "unlocking", AWS_REGION = "ap-northeast-1" }
```

請確認你本機存在 `unlocking` profile，否則 MCP 無法調用 AWS API。

---

## 9. 常見問題

### Q1：`Unable to locate credentials`

- 尚未設定 profile，或 profile 名稱不一致。
- 先執行 `aws configure list-profiles` 確認有 `unlocking`。

### Q2：`The SSO session has expired or is invalid`

```bash
aws sso login --profile unlocking
```

### Q3：`AccessDeniedException`

- 身分正確但 IAM 權限不足。
- 請附上「完整 action + resource + error message」給管理員補權限。

### Q4：Region 不一致導致查不到資源

- 明確加上 `--region ap-northeast-1` 測試。
- 或設定：

```bash
aws configure set region ap-northeast-1 --profile unlocking
```

---

## 10. 安全建議

- Access Key 嚴禁寫入 Git 或分享在聊天室。
- 優先使用短期憑證（SSO / AssumeRole）。
- 需要長期 Access Key 時，定期輪替並立即停用舊金鑰。
- 離職或權限變更時，立即移除 profile 與憑證。
