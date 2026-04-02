<?php

namespace App\Traits;

use App\Models\Company;
use App\Models\Scopes\WithCompanyIdScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BootedMethodOfModel
{
    protected static bool $disableUpdatingEvent = false; // 是否禁用 updating 事件

    /**
     * 禁用或啟用 updating 事件
     * 例如調整審核狀態不想更新者為審核者時可用
     */
    public static function disableUpdatingEvent(bool $state): void
    {
        static::$disableUpdatingEvent = $state;
    }

    /**
     * 檢查是否禁用 updating 事件
     */
    public static function isUpdatingEventDisabled(): bool
    {
        return static::$disableUpdatingEvent;
    }

    /**
     * The "booted" method of the model.
     * https://filamentphp.com/docs/3.x/panels/tenancy#simple-one-to-many-tenancy
     */
    protected static function booted(): void
    {
        $user = auth()->user();

        if ($user instanceof User) {
            $userId = $user->id;
            $companyId = $user->company_id;
            $hasGlobalAccess = $user->isPlatformStaff();

            static::creating(function ($model) use ($userId, $companyId, $hasGlobalAccess) {
                $model->created_by = $userId;
                $model->updated_by = $userId;

                if (is_null($model->company_id) || ! $hasGlobalAccess) {
                    $model->company_id = $companyId;
                }
            });

            static::updating(function ($model) use ($userId, $companyId, $hasGlobalAccess) {
                if (! static::isUpdatingEventDisabled()) {
                    $model->updated_by = $userId;
                }
                if (is_null($model->company_id) || ! $hasGlobalAccess) {
                    $model->company_id = $companyId;
                }
            });

            static::deleting(function ($model) use ($userId, $companyId, $hasGlobalAccess) {
                $model->updated_by = $userId;
                if (is_null($model->company_id) || ! $hasGlobalAccess) {
                    $model->company_id = $companyId;
                }
            });

            static::deleted(function ($model) use ($userId, $companyId, $hasGlobalAccess) {
                $model->updated_by = $userId;
                if (is_null($model->company_id) || ! $hasGlobalAccess) {
                    $model->company_id = $companyId;
                }
            });
        }

        static::addGlobalScope(new WithCompanyIdScope());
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

    /**
     * @return BelongsTo<Company, Model>
     */
    public function company(): BelongsTo
    {
        /** @var BelongsTo<Company, Model> $relation */
        $relation = $this->belongsTo(Company::class);

        return $relation;
    }
}
