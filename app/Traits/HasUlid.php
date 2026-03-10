<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait HasUlid
{
    /**
     * 自動在 creating 事件填入 ULID（若目前為空）
     */
    public static function bootHasUlid(): void
    {
        static::creating(function (self $model): void {
            $column = $model->getUlidColumn();

            if (! $model->isFillable($column) && ! array_key_exists($column, $model->getAttributes())) {
                return;
            }

            if (empty($model->{$column})) {
                $model->{$column} = (string) Str::ulid();
            }
        });
    }

    /**
     * 取得 ULID 欄位名稱，預設 'ulid'
     * 你可以在 Model 上定義 `public const ULID_COLUMN = '...';` 來覆蓋
     */
    public function getUlidColumn(): string
    {
        return \defined(static::class.'::ULID_COLUMN')
            ? (string) constant(static::class.'::ULID_COLUMN')
            : 'ulid';
    }

    /**
     * 讓你可以在 Model 上設定：
     *   protected bool $useUlidAsRouteKey = true;
     * 來改用 ULID 做 route model binding。
     */
    public function getRouteKeyName(): string
    {
        // 若未設定或為 false，走原本邏輯
        if (! property_exists($this, 'useUlidAsRouteKey') || $this->useUlidAsRouteKey !== true) {
            return parent::getRouteKeyName();
        }

        return $this->getUlidColumn();
    }

    /**
     * 快速依 ULID 查詢：Model::whereUlid($ulid)->first()
     */
    /**
     * @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeWhereUlid(Builder $query, string $ulid): Builder
    {
        return $query->where($this->getUlidColumn(), $ulid);
    }

    /**
     * 取得目前實例的 ULID 字串
     */
    public function getUlid(): ?string
    {
        $column = $this->getUlidColumn();
        return $this->{$column} ?? null;
    }
}
