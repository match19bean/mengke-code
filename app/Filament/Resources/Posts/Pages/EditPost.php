<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Enums\PostStatusEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\Posts\PostResource;
use App\Mail\ContentReview;
use App\Mail\ReviewResult;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

/**
 * @property Post $record
 */
class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    public Post $post;

    protected function alterStatus(?PostStatusEnum $status): void
    {
        Post::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            $user = Auth::user();

            if ($status && $user && $user->hasRole(RolesEnum::SUPER_ADMIN)) {

                $this->record->active = $status;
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
            Post::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function reviewPost(bool $result): void
    {
        Post::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            $user = Auth::user();
            if ($result) {

                // 1. 更新文章狀態為「審核完成」，如果剛好到達上架時間直接改為上架
                if ($this->record->start_date <= now()) {
                    $this->record->active = PostStatusEnum::PUBLISHED;
                } else {
                    $this->record->active = PostStatusEnum::VERIFIED;
                }

                $this->record->save();

                // 3. 顯示成功訊息
                Notification::make()
                    ->success() // 設置為成功通知
                    ->title('審核通過，等待文章上架') // 設置通知標題
                    ->send();
            } else {
                // 1. 更新文章狀態為「草稿」
                $this->record->active = PostStatusEnum::DRAFT;
                $this->record->save();
                $this->record->fresh();
                // 3. 顯示訊息
                Notification::make()
                    ->danger()
                    ->title('已退回修改。')
                    ->send();
            }

            if ($this->record->createdUser?->hasRole([RolesEnum::SUPER_ADMIN, RolesEnum::ADMIN, RolesEnum::EDITOR])) {
                $url = route('filament.admin.resources.posts.edit', $this->record->id);
            } else {
                $url = url('member-panel'.route('platform.posts.edit', $this->record->id, absolute: false));
            }

            $reviewerName = $user?->name;

            Mail::to($this->record->createdUser?->email)->send(new ReviewResult(
                type: $this->record->type->getLabel(),
                title: $this->record->title,
                approved: $result,
                comment: $result ? '內容不符合規範，請重新調整後再次提交審查。' : '系統會依照上架日期在平台上公開展示，感謝您的用心。',
                reviewedAt: Carbon::now(),
                reviewer: $reviewerName ?? '未知',
                reviewUrl: $url
            ));
        } finally {
            Post::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function submitPost(): void
    {

        Post::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            // 1. 更新文章狀態為「審核中」
            $this->record->active = PostStatusEnum::PENDING;
            $this->record->save();

            $submitter = $this->resolveAuthenticatedUserDetails();

            Mail::to(config('project.review_email'))->send(new ContentReview(
                type: $this->record->type->getLabel(),
                title: $this->record->title,
                overview: $this->record->overview,
                submitterName: $submitter['name'],
                submitterEmail: $submitter['email'],
                submitterRole: $submitter['role'],
                submittedAt: Carbon::now(),
                reviewUrl: route('filament.admin.resources.posts.edit', $this->record->id)
            ));

            // 3. 顯示成功訊息
            Notification::make()
                ->success() // 設置為成功通知
                ->title('已送出，等待管理員審核。') // 設置通知標題
                ->send();
        } finally {
            Post::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function getHeaderActions(): array
    {
        $user = Auth::user();
        $canDeletePost = (bool) ($user?->can('Delete:Post'));
        $canForceDeletePost = (bool) ($user?->can('ForceDelete:Post'));
        $canRestorePost = (bool) ($user?->can('Restore:Post'));
        $canForceUpdateStatus = (bool) ($user?->hasRole(RolesEnum::SUPER_ADMIN));
        $canReviewPost = (bool) ($user?->hasAnyRole([RolesEnum::ADMIN, RolesEnum::SUPER_ADMIN]));
        $isPlatformStaff = (bool) ($user?->is_platform_staff);

        return [
            DeleteAction::make()
                ->visible(fn ($record) => $canDeletePost && $record->active !== PostStatusEnum::PUBLISHED),
            ForceDeleteAction::make()
                ->visible(function (Post $record) use ($canForceDeletePost): bool {
                    if (! $canForceDeletePost) {
                        return false;
                    }

                    return $record->trashed();
                }),
            RestoreAction::make()
                ->visible(function (Post $record) use ($canRestorePost): bool {
                    if (! $canRestorePost || $record->active == PostStatusEnum::PUBLISHED) {
                        return false;
                    }

                    return $record->trashed();
                }),
            ActionGroup::make([
                Action::make('draft')
                    ->label(PostStatusEnum::DRAFT->getLabel())
                    ->color('draft')
                    ->icon('ri-skip-down-fill')
                    ->action(fn () => $this->alterStatus(PostStatusEnum::DRAFT))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.admin_ctl.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.admin_ctl.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.admin_ctl.approve')),
                Action::make('published')
                    ->label(PostStatusEnum::PUBLISHED->getLabel())
                    ->color('primary')
                    ->icon('ri-skip-up-fill')
                    ->action(fn () => $this->alterStatus(PostStatusEnum::PUBLISHED))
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
                ->visible(fn () => $canForceUpdateStatus),
            Action::make('SubmitCourse')
                ->label(__('cruds.review.submit'))
                ->color('primary')
                ->icon('ri-send-plane-fill')
                ->action(fn () => $this->submitPost())
                ->requiresConfirmation()
                ->modalHeading(__('cruds.review.modal_title'))
                ->modalDescription(__('cruds.review.submit_desc'))
                ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.review.submit_confirm'))
                ->visible(fn () => $this->record->active === PostStatusEnum::DRAFT), // 僅在草稿狀態顯示送審

            ActionGroup::make([
                Action::make('approve')
                    ->label(__('cruds.review.approve'))
                    ->color('success')
                    ->icon('ri-user-follow-line')
                    ->action(fn () => $this->reviewPost(true))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.review.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.review.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.review.approve')),
                Action::make('reject')
                    ->label(__('cruds.review.reject'))
                    ->color('danger')
                    ->icon('ri-user-unfollow-line')
                    ->action(fn () => $this->reviewPost(false))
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
                ->visible(fn () => $this->record->active === PostStatusEnum::PENDING && $canReviewPost && $isPlatformStaff),
        ];
    }

    /**
     * 儲存前處理資料
     */
    public function mutateFormDataBeforeSave(array $data): array
    {

        if (isset($data['cover'])) {
            // 移除 cover 欄位，避免更新到資料表中
            unset($data['cover']);
        }
        if ($this->record->active == PostStatusEnum::PUBLISHED || $this->record->active == PostStatusEnum::VERIFIED) {
            // 更新文章狀態為「審核中」
            $this->record->active = PostStatusEnum::PENDING;

            $submitter = $this->resolveAuthenticatedUserDetails();

            Mail::to(config('project.review_email'))->send(new ContentReview(
                type: $this->record->type->getLabel(),
                title: $this->record->title,
                overview: $this->record->overview,
                submitterName: $submitter['name'],
                submitterEmail: $submitter['email'],
                submitterRole: $submitter['role'],
                submittedAt: Carbon::now(),
                reviewUrl: route('filament.admin.resources.posts.edit', $this->record->id)
            ));

            Notification::make()
                ->warning()
                ->title('文章下架並進入審核階段')
                ->body('請重新確認文章審核進度!!')
                ->persistent()->send();
        }

        return $data;
    }

    /**
     * @return array{name:string,email:string,role:string}
     */
    private function resolveAuthenticatedUserDetails(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [
                'name'  => '未知',
                'email' => '未知',
                'role'  => '（無角色）',
            ];
        }

        /** @var Role|null $role */
        $role = $user->roles()->first();

        return [
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $role ? $role->name : '（無角色）',
        ];
    }

    /**
     * 隱藏預設Form的儲存按鈕
     *
     * @return array|Action[]|ActionGroup[]
     */
    protected function getFormActions(): array
    {
        return [
            //	        Action::make('save')
            //		        ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
            //		        ->requiresConfirmation()
            //		        ->modalDescription("If you change the associated landing page your current config will be lost")
            //		        ->modalIconColor('danger')
            //		        ->action(fn () => $this->save())
            //		        ->keyBindings(['mod+s'])
        ];
    }
}
