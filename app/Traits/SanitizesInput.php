<?php

namespace App\Traits;

use Illuminate\Support\Arr;
use Mews\Purifier\Facades\Purifier;

trait SanitizesInput
{
    /**
     * 清理輸入的資料
     *
     * @param  mixed  $data
     * @param  string  $purifierConfig
     * @param  bool  $usePurifier
     * @return mixed
     */
    public function sanitize(
        mixed $data,
        bool $usePurifier = false,
        string $purifierConfig = 'default',
        ?string $allowedTags = null
    ): mixed {
        if (is_array($data)) {
            return array_map(
                fn ($item) => $this->sanitize($item, $usePurifier, $purifierConfig, $allowedTags),
                $data
            );
        }

        $value = is_string($data) ? $data : (string) $data;

        if ($usePurifier) {
            // 使用 purifier 做更嚴格的清理（防 XSS）
            $cleaned = Purifier::clean(trim($value), $purifierConfig);

            return is_string($cleaned) ? $cleaned : (string) $cleaned;
        }

        // 預設 strip_tags
        return strip_tags($value, $allowedTags ?? '');
    }

    /**
     * 清理陣列中的指定欄位
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @param  string|null  $allowedTags
     * @param  bool  $usePurifier
     * @return array<string, mixed>
     */
    public function sanitizeFields(array $data, array $fields, ?string $allowedTags = null, bool $usePurifier = false): array
    {
        foreach ($fields as $field) {
            if (Arr::has($data, $field)) {
                $data[$field] = $this->sanitize(
                    Arr::get($data, $field),
                    usePurifier: $usePurifier,
                    allowedTags: $allowedTags
                );
            }
        }
        return $data;
    }
}
