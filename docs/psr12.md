# PSR-12：Coding Style

> 本文件為 PSR-12 的中文化整理版，適用於 Laravel 與一般 PHP 專案，用於統一團隊程式碼風格。

---

# 1. 概述

PSR-12 建立在 **PSR-1** 基礎上，提供更完整的程式排版規範，使程式碼維持一致、清晰與可讀性。

---

# 2. 檔案結構

## 2.1 PHP 標籤

所有 PHP 檔案必須使用：

```php
<?php
```

不得使用短標籤 `<?` 或 `<?=`（Blade 例外）。

---

## 2.2 字元編碼

- 所有檔案必須使用 **UTF-8 無 BOM**

---

## 2.3 單一責任檔案

每個檔案只能包含：

- 一個 class / interface / trait / enum  
  或
- 一組純 PHP 程式碼（不建議混寫）

檔案結尾必須以換行結束。

---

# 3. namespace 與 use 規範

## 3.1 namespace 宣告

- `namespace` 後需空一行
- `use` 區塊與其他程式碼之間也需空一行

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController {}
```

---

## 3.2 use 規則

- 每行一個 use
- 建議按字母排序
- use 區塊必須緊接 namespace 之後

---

# 4. 類別與介面

## 4.1 類別命名

- 使用 **StudlyCase**
- 檔案名稱必須與類別名稱一致

---

## 4.2 大括號位置

PSR-12 要求大括號 **必須獨立一行**：

```php
class UserController
{
    public function store()
    {
        //
    }
}
```

---

## 4.3 縮排

- 一律使用 **4 個空白**
- 禁用 Tab

---

# 5. 成員順序（建議）

非強制，但 Laravel 社群普遍遵循：

1. `const`
2. 屬性（public → protected → private）
3. 建構子
4. 方法（public → protected → private）

---

# 6. 方法與函式規範

## 6.1 方法宣告格式

```php
public function create(string $name, int $age): void
{
}
```

- 參數逗號後必須有空白
- 回傳型別能加就加

---

## 6.2 多行參數格式

```php
public function create(
    string $name,
    int $age,
    bool $isActive,
    array $options,
): void {
}
```

- 括號內部換行時，結尾逗號可保留（建議保留）

---

## 6.3 return 型別

```php
public function count(): int
{
    return 10;
}
```

---

# 7. 控制敘述（if / else / foreach / while）

## 7.1 空格規則

控制語句後面必須加空白：

```php
if ($condition) {
}
```

---

## 7.2 括號格式

```php
if ($a) {
    //
} else {
    //
}
```

---

## 7.3 避免單行 if

```php
// ❌ 避免
if ($a) return;

// ✅ 正確
if ($a) {
    return;
}
```

---

# 8. 運算子空格

## 8.1 二元運算子（需空白）

```php
$a = $b + $c;
$name = $first . ' ' . $last;
```

## 8.2 一元運算子（不需空白）

```php
$i++;
++$i;
```

---

# 9. 陣列格式

## 9.1 單行陣列

```php
$user = ['name' => 'Ryan', 'age' => 28];
```

## 9.2 多行陣列

```php
$user = [
    'name' => 'Ryan',
    'age' => 28,
];
```

- 結尾逗號建議保留（利於 diff）

---

# 10. try-catch 規範

```php
try {
    // ...
} catch (Exception $e) {
    // ...
} finally {
    // ...
}
```

大括號必須換行。

---

# 11. 匿名函式（Closure）

```php
$callback = function (int $id): string {
    return (string) $id;
};
```

## 使用 use 時：

```php
$callback = function () use ($user) {
    return $user->name;
};
```

---

# 12. PHP 檔案中的混合內容

PSR-12 建議：

- PHP 與 HTML 不應混寫（Laravel Blade 除外）

---

# 13. 通用程式碼風格補充（非 PSR-12，但框架常用）

## 13.1 命名規則

- 方法 / 變數：`camelCase`
- 類別：`StudlyCase`
- 常數：全大寫加底線 `MAX_COUNT`

---

# 附錄：比對範例

**PSR-12 正確範例：**

```php
<?php

namespace App\Services;

use App\Models\User;

class UserService
{
    public function updateUser(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }
}
```
