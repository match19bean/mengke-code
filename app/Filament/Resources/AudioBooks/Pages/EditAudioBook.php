<?php

namespace App\Filament\Resources\AudioBooks\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Cache;
use Spatie\Permission\Models\Role;
use App\Enums\AudioBookStatusEnum;
use App\Enums\CourseStatusEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\AudioBooks\AudioBookResource;
use App\Mail\ContentReview;
use App\Mail\ReviewResult;
use App\Models\Course;
use App\Models\Product;
use App\Services\course\CourseService;
use App\Services\Tiptap\TiptapService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/**
 * @property Course $record
 */
class EditAudioBook extends EditRecord
{
    protected static string $resource = AudioBookResource::class;

    protected ?string $isbn = null;

    protected ?string $eisbn = null;

    /** @var array<int|string, mixed>|string|null */
    protected array|string|null $productDetailIntro = null;

    /** @var array<int|string, mixed>|string|null */
    protected array|string|null $productDetailDescription = null;

    /** @var array<int|string, mixed> */
    protected array $videoLinks = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->requiresConfirmation(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
            ActionGroup::make([
                Action::make('draft')
                    ->label(AudioBookStatusEnum::DRAFT->getLabel())
                    ->color('draft')
                    ->icon('ri-skip-down-fill')
                    ->action(fn () => $this->alterStatus(CourseStatusEnum::DRAFT))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.admin_ctl.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.admin_ctl.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.admin_ctl.approve')),
                Action::make('published')
                    ->label(AudioBookStatusEnum::PUBLISHED->getLabel())
                    ->color('primary')
                    ->icon('ri-skip-up-fill')
                    ->action(fn () => $this->alterStatus(CourseStatusEnum::PUBLISHED))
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
                ->visible(function () {
                    $user = Auth::user();

                    if (! $user) {
                        return false;
                    }

                    return $user->hasRole(RolesEnum::SUPER_ADMIN);
                }),
            Action::make('SubmitCourse')
                ->label(__('cruds.review.submit'))
                ->color('primary')
                ->icon('ri-send-plane-fill')
                ->action(fn () => $this->submitCourse())
                ->requiresConfirmation()
                ->modalHeading(__('cruds.review.modal_title'))
                ->modalDescription(__('cruds.review.submit_desc'))
                ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.review.submit_confirm'))
                ->visible(fn () => $this->record->status === CourseStatusEnum::DRAFT), // 僅在草稿狀態顯示送審

            ActionGroup::make([
                Action::make('approve')
                    ->label(__('cruds.review.approve'))
                    ->color('success')
                    ->icon('ri-user-follow-line')
                    ->action(fn () => $this->reviewCourse(true))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.review.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.review.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.review.approve')),
                Action::make('reject')
                    ->label(__('cruds.review.reject'))
                    ->color('danger')
                    ->icon('ri-user-unfollow-line')
                    ->action(fn () => $this->reviewCourse(false))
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
                ->visible(function () {
                    if ($this->record->status !== CourseStatusEnum::PENDING) {
                        return false;
                    }

                    $user = Auth::user();

                    if (! $user) {
                        return false;
                    }

                    return $user->hasAnyRole([RolesEnum::ADMIN, RolesEnum::SUPER_ADMIN])
                        && $user->is_platform_staff;
                }),
        ];
    }

    protected function alterStatus(?CourseStatusEnum $status): void
    {
        Course::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            $user = Auth::user();

            if ($status && $user && $user->hasRole(RolesEnum::SUPER_ADMIN)) {
                $this->record->status = $status;
                $this->record->save();
                $product = $this->record->product;

                if ($product) {
                    if ($status == CourseStatusEnum::PUBLISHED) {
                        $product->active = true;
                    } else {
                        $product->active = false;
                    }
                    $product->save();
                }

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
            Course::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function reviewCourse(bool $result): void
    {
        Course::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            if ($result) {
                // 1. 更新課程狀態為「審核完成」
                $this->record->status = CourseStatusEnum::VERIFIED;
                $this->record->save();

                // 3. 顯示成功訊息
                Notification::make()
                    ->success() // 設置為成功通知
                    ->title('審核通過，等待課程上架') // 設置通知標題
                    ->send();
            } else {
                // 1. 更新課程狀態為「草稿」
                $this->record->status = CourseStatusEnum::DRAFT;
                $this->record->save();

                // 3. 顯示訊息
                Notification::make()
                    ->danger()
                    ->title('已退回修改。')
                    ->send();
            }

            if ($this->record->createdUser?->hasRole([RolesEnum::SUPER_ADMIN, RolesEnum::ADMIN, RolesEnum::EDITOR])) {
                $url = route('filament.admin.resources.audio-books.edit', $this->record->id);
            } else {
                $url = '';
            }

            Mail::to($this->record->createdUser?->email)->send(new ReviewResult(
                type: $this->record->type->getLabel(),
                title: $this->record->name,
                approved: $result,
                comment: $result ? '內容不符合規範，請重新調整後再次提交審查。' : '系統會依照上架日期在平台上公開展示，感謝您的用心。',
                reviewedAt: Carbon::now(),
                reviewer: auth()->user()->name ?? '未知',
                reviewUrl: $url
            ));
        } finally {
            Course::disableUpdatingEvent(false); // 恢復事件
        }
    }

    protected function submitCourse(): void
    {
        Course::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            $submitter = $this->resolveAuthenticatedUserDetails();
            // 1. 更新課程狀態為「審核中」
            $this->record->status = CourseStatusEnum::PENDING;
            $this->record->save();

            Mail::to(config('project.review_email'))->send(new ContentReview(
                type: $this->record->type->getLabel(),
                title: $this->record->name,
                overview: '未提供',
                submitterName: $submitter['name'],
                submitterEmail: $submitter['email'],
                submitterRole: $submitter['role'],
                submittedAt: Carbon::now(),
                reviewUrl: route('filament.admin.resources.audio-books.edit', $this->record->id)
            ));

            // 3. 顯示成功訊息
            Notification::make()
                ->success() // 設置為成功通知
                ->title('已送出，等待管理員審核。') // 設置通知標題
                ->send();
        } finally {
            Course::disableUpdatingEvent(false); // 恢復事件
        }
    }

    /**
     * 儲存前處理資料
     */
    public function mutateFormDataBeforeSave(array $data): array
    {
        $this->captureProductIdentifiers($data);
        $this->captureProductDetailFields($data);
        $this->videoLinks = $data['video_links'] ?? [];

        unset($data['isbn'], $data['eisbn'], $data['intro'], $data['description'], $data['video_links']);

        if ($this->record->status != CourseStatusEnum::PENDING && $this->record->status != CourseStatusEnum::DRAFT && $this->record->status != CourseStatusEnum::ARCHIVE) {
            // 更新課程狀態為「審核中」
            $this->record->status = CourseStatusEnum::PENDING;

            $submitter = $this->resolveAuthenticatedUserDetails();

            Mail::to(config('project.review_email'))->send(new ContentReview(
                type: $this->record->type->getLabel(),
                title: $this->record->name,
                overview: '未提供',
                submitterName: $submitter['name'],
                submitterEmail: $submitter['email'],
                submitterRole: $submitter['role'],
                submittedAt: Carbon::now(),
                reviewUrl: route('filament.admin.resources.audio-books.edit', $this->record->id)
            ));

            Notification::make()
                ->warning()
                ->title('有聲書下架並進入審核階段')
                ->body('請重新確認有聲書審核進度!!')
                ->persistent()->send();
        }

        if (isset($data['isFree'])) {

            if ($data['isFree']) {
                $data['list_price'] = 0;
            }

            unset($data['isFree']);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        Course::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            $service = new CourseService();
            $service->countUnits($this->record);
        } finally {
            Course::disableUpdatingEvent(false); // 恢復事件
        }

        // 1. 確保有對應的 product
        $product = Product::where('number', $this->record->id)->first();

        if ($product) {
            // 2. 更新 product 基本信息
            $product->title = $this->record->name.'|'.$this->record->title;
            $product->start_date = $this->record->start_date;
            $product->end_date = $this->record->end_date;
            $product->lang = $this->record->lang;
            $product->list_price = $this->record->list_price;
            $product->isbn = $this->isbn;
            $product->eisbn = $this->eisbn;
            $product->video_links = empty($this->videoLinks) ? null : $this->videoLinks;
            if ($this->record->status !== CourseStatusEnum::PUBLISHED) {
                $product->active = false;
            }

            $product->save();

            // 同步 tags（這裡要先取出 tag 名稱陣列）
            $tagNames = $this->record->tags->pluck('name')->toArray();
            $product->syncTags($tagNames);

            $res = $product->productDetail()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'description' => $this->productDetailDescription,
                    'intro'       => $this->productDetailIntro,
                ],
            );

            $this->record->units()->update(['isFree' => $this->record->list_price == 0]);
        }
        // 新上架有聲書 cache 清除
        Cache::forget('latestAudioBooks');
    }

    /**
     * 取得登入者資訊，提供審核郵件使用。
     *
     * @return array{name:string,email:string,role:string}
     */
    private function resolveAuthenticatedUserDetails(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [
                'name'  => '未提供',
                'email' => '未提供',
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
            // 覆寫這個方法以隱藏預設的按鈕
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function captureProductIdentifiers(array $data): void
    {
        $this->isbn = $this->normalizeIdentifier($data['isbn'] ?? null);
        $this->eisbn = $this->normalizeIdentifier($data['eisbn'] ?? null);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function captureProductDetailFields(array $data): void
    {
        $intro = $data['intro'] ?? null;
        $description = $data['description'] ?? null;

        $this->productDetailIntro = is_array($intro) || is_string($intro)
            ? TiptapService::sanitizeBackground($intro)
            : null;

        $this->productDetailDescription = is_array($description) || is_string($description)
            ? TiptapService::sanitizeBackground($description)
            : null;
    }

    private function normalizeIdentifier(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
