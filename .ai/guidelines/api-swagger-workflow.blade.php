## API 開發工作流程（API + Swagger 同步）

- **每當新增或修改 API 端點，必須同步在 `app/Docs` 下建立或更新對應的 Swagger 文件。**
- Swagger 文件使用 PHP 8 Attribute 語法（`use OpenApi\Attributes as OA;`），放在 `app/Docs/{模組}/` 底下。
- 新增 API 後執行 `./vendor/bin/sail artisan l5-swagger:generate` 確認文件產生無誤。
- Swagger 文件與 API 實作屬於同一個 commit，不得分開提交。
