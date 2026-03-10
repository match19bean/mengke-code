<?php

namespace App\Filament\Resources\Serials\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Enums\RolesEnum;
use App\Enums\SerialStatusEnum;
use App\Filament\Resources\Serials\SerialResource;
use App\Models\Serial;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

/**
 * @property Serial $record
 */
class EditSerial extends EditRecord
{
    protected static string $resource = SerialResource::class;

    protected mixed $mediaUUID;

    protected function getHeaderActions(): array
    {
        $user = Auth::user();
        $isSuperAdmin = $user?->hasRole(RolesEnum::SUPER_ADMIN) ?? false;
        $canReview = $user?->hasAnyRole([RolesEnum::ADMIN, RolesEnum::SUPER_ADMIN]) ?? false;

        return [
            DeleteAction::make()->requiresConfirmation(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
            ActionGroup::make([
                Action::make('draft')
                    ->label(SerialStatusEnum::DRAFT->getLabel())
                    ->color('draft')
                    ->icon('ri-skip-down-fill')
                    ->action(fn () => $this->alterStatus(SerialStatusEnum::DRAFT))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.admin_ctl.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.admin_ctl.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.admin_ctl.approve')),
                Action::make('published')
                    ->label(SerialStatusEnum::PUBLISHED->getLabel())
                    ->color('primary')
                    ->icon('ri-skip-up-fill')
                    ->action(fn () => $this->alterStatus(SerialStatusEnum::PUBLISHED))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.admin_ctl.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.admin_ctl.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.admin_ctl.approve')),
            ])
                ->label(__('cruds.admin_ctl.title'))
                ->icon('ri-shield-flash-line')
                ->color('primary')
                ->button()
                ->visible(fn (): bool => $isSuperAdmin),
            Action::make('SubmitSerial')
                ->label(__('cruds.review.submit'))
                ->color('primary')
                ->icon('ri-send-plane-fill')
                ->action(fn () => $this->submitSerial())
                ->requiresConfirmation()
                ->modalHeading(__('cruds.review.modal_title'))
                ->modalDescription(__('cruds.review.submit_desc'))
                ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.review.submit_confirm'))
                ->visible(fn () => $this->record->status === SerialStatusEnum::DRAFT), // 僅在草稿狀態顯示送審

            ActionGroup::make([
                Action::make('approve')
                    ->label(__('cruds.review.approve'))
                    ->color('success')
                    ->icon('ri-user-follow-line')
                    ->action(fn () => $this->reviewSerial(true))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.review.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.review.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.review.approve')),
                Action::make('reject')
                    ->label(__('cruds.review.reject'))
                    ->color('danger')
                    ->icon('ri-user-unfollow-line')
                    ->action(fn () => $this->reviewSerial(false))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.review.modal_title'))
                    ->modalIcon('ri-close-line')
                    ->modalDescription(__('cruds.review.reject_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.review.reject')),
            ])
                ->label(__('cruds.review.title'))
                ->icon('ri-pass-pending-line')
                ->color('primary')
                ->button()
                ->visible(
                    fn () => $this->record->status === SerialStatusEnum::PENDING && // 僅在審核狀態顯示
                        $canReview
                ),
        ];
    }

    protected function alterStatus(?SerialStatusEnum $status): void
    {
        Serial::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            if ($status && (Auth::user()?->hasRole(RolesEnum::SUPER_ADMIN) ?? false)) {
                $this->record->status = $status;
                $this->record->save();
                Notification::make()
                    ->success()
                    ->title('已強制更新狀態。')
                    ->send();
            } else {
                Notification::make()
                    ->danger()
                    ->title('操作異常!')
                    ->send();
            }
        } finally {
            Serial::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function reviewSerial(bool $result): void
    {
        Serial::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            if ($result) {
                // 1. 更新課程狀態為「審核完成」
                $this->record->status = SerialStatusEnum::VERIFIED;
                $this->record->save();

                // 2. todo:發送通知給creator
                // $this->notifyCreator();

                // 3. 顯示成功訊息
                Notification::make()
                    ->success() // 設置為成功通知
                    ->title('審核通過，等待課程上架') // 設置通知標題
                    ->send();
            } else {
                // 1. 更新課程狀態為「草稿」
                $this->record->status = SerialStatusEnum::DRAFT;
                $this->record->save();

                // 2. todo:發送通知給creator
                // $this->notifyCreator();

                // 3. 顯示訊息
                Notification::make()
                    ->danger()
                    ->title('已退回修改。')
                    ->send();
            }
        } finally {
            Serial::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function submitSerial(): void
    {
        Serial::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            // 1. 更新課程狀態為「審核中」
            $this->record->status = SerialStatusEnum::PENDING;
            $this->record->save();

            // 2. todo:發送通知給管理員
            // $this->notifyManagers();

            // 3. 顯示成功訊息
            Notification::make()
                ->success() // 設置為成功通知
                ->title('已送出，等待管理員審核。') // 設置通知標題
                ->send();
        } finally {
            Serial::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function beforeSave(): void
    {
        // dd($this->record, $this->record->getFirstMedia('course-cover'));
        $this->mediaUUID = $this->record->getFirstMedia('course-cover')?->uuid;
    }

    /**
     * 隱藏預設Form的儲存按鈕
     *
     * @return array|Action[]|ActionGroup[]
     */
    protected function getFormActions(): array
    {
        return [
            // 覆寫這個方法以隱藏預設的按鈕
        ];
    }
}
