<?php

namespace App\Filament\Resources\Points\Pages;

use App\Enums\PointTypeEnum;
use App\Contracts\Pointable;
use App\Filament\Resources\Points\PointResource;
use App\Models\Point;
use App\Models\User;
use App\Services\Points\PointService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @property Point $record
 */
class CreatePoint extends CreateRecord
{
    protected static string $resource = PointResource::class;

    protected function beforeCreate(): void
    {
        $rawType = $this->data['type'] ?? null;
        $type = $rawType instanceof PointTypeEnum ? $rawType : PointTypeEnum::tryFrom((int) $rawType);
        if ($type !== PointTypeEnum::REDEEM) {
            return;
        }

        $userId = (int) ($this->data['user_id'] ?? 0);
        $user = User::query()->find($userId);
        if (! $user) {
            throw ValidationException::withMessages(['data.user_id' => '請選擇有效的會員。']);
        }

        $points = (int) ($this->data['points'] ?? 0);
        if (! $user->hasPoints($points, PointTypeEnum::REDEEM)) {
            Notification::make()
                ->warning()
                ->title('點數不足')
                ->body('會員點數不足，無法扣除。')
                ->send();

            throw ValidationException::withMessages(['data.points' => '點數不足，無法扣除。']);
        }
    }

    protected function afterCreate(): void
    {
        // $this->record 就是剛建立成功的 Model
        DB::afterCommit(function () {
            $pointable = $this->record->pointable;
            $user = $this->record->user;

            if (! $pointable instanceof Pointable && $user instanceof Pointable) {
                $pointable = $user;
            }

            if ($pointable instanceof Pointable && $user instanceof User) {
                (new PointService($pointable, $user))->recalculateUserPoints();
            }
        });
    }

    protected function getRedirectUrl(): string
    {
        $email = $this->record->user?->email;
        $query = $email ? '?search=' . $email : '';

        return $this->getResource()::getUrl('index') . $query;
    }
}
