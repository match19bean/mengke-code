<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BootedMethodOfModelWithOutCompany
{
    protected static bool $disableUpdatingEvent = false; // 是否禁用 updating 事件

    /**
     * 禁用或啟用 updating 事件
     *
     * @param bool $state
     */
    public static function disableUpdatingEvent(bool $state): void
    {
        static::$disableUpdatingEvent = $state;
    }

    /**
     * 檢查是否禁用 updating 事件
     *
     * @return bool
     */
    public static function isUpdatingEventDisabled(): bool
    {
        return static::$disableUpdatingEvent;
    }

    /**
     * 沒有其他booted需要調用的話可直接用trait就好
     * The "booted" method of the model.
     * https://filamentphp.com/docs/3.x/panels/tenancy#simple-one-to-many-tenancy
     */
    protected static function booted(): void
    {
        $userId = 1;
        if (!is_null(auth()->user())) {
            $user = auth()->user();
            $userId = $user->id;
        }

        static::creating(function ($model) use ($userId) {
            $model->created_by = $userId;
            $model->updated_by = $userId;
        });

        static::updating(function ($model) use ($userId) {
            if (!static::isUpdatingEventDisabled()) { // 使用公開的方法
                $model->updated_by = $userId;
            }
        });

        static::deleting(function ($model) use ($userId) {
            $model->updated_by = $userId;
        });

        static::deleted(function ($model) use ($userId) {
            $model->updated_by = $userId;
        });
    }

    /**
     * 若需要手動調用就呼叫這個
     * The "bootedMethodOfModelWithOutCompany" method of the model.
     * https://filamentphp.com/docs/3.x/panels/tenancy#simple-one-to-many-tenancy
     */
    protected static function bootedMethodOfModelWithOutCompany(): void
    {
        $userId = 1;

        if (!is_null(auth()->user())) {
            $user = auth()->user();
            $userId = $user->id;
        }


        static::creating(function ($model) use ($userId) {
            $model->created_by = $userId;
            $model->updated_by = $userId;
        });

        static::updating(function ($model) use ($userId) {
            if (!static::isUpdatingEventDisabled()) { // 使用公開的方法
                $model->updated_by = $userId;
            }
        });

        static::deleting(function ($model) use ($userId) {
            $model->updated_by = $userId;
        });

        static::deleted(function ($model) use ($userId) {
            $model->updated_by = $userId;
        });
    }

    /**
     * @return BelongsTo<User, Model>
     */
    public function createdUser(): BelongsTo
    {
        /** @var BelongsTo<User, Model> $relation */
        $relation = $this->belongsTo(User::class, 'created_by', 'id');

        return $relation;
    }

    /**
     * @return BelongsTo<User, Model>
     */
    public function updatedUser(): BelongsTo
    {
        /** @var BelongsTo<User, Model> $relation */
        $relation = $this->belongsTo(User::class, 'updated_by', 'id');

        return $relation;
    }
}
