<?php

namespace App\Filament\Resources\Courses\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Exception;
use Spatie\Permission\Models\Role;
use App\Enums\CourseStatusEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\Courses\CourseResource;
use App\Mail\ContentReview;
use App\Mail\ReviewResult;
use App\Models\Course;
use App\Models\Product;
use App\Services\course\CourseService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * @property Course $record
 */
class EditCourse extends EditRecord
{
    protected static string $resource = CourseResource::class;

    protected mixed $mediaUUID;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->requiresConfirmation(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
            ActionGroup::make([
                Action::make('draft')
                    ->label(CourseStatusEnum::DRAFT->getLabel())
                    ->color('draft')
                    ->icon('ri-skip-down-fill')
                    ->action(fn () => $this->alterStatus(CourseStatusEnum::DRAFT))
                    ->requiresConfirmation()
                    ->modalHeading(__('cruds.admin_ctl.modal_title'))
                    ->modalIcon('ri-check-line')
                    ->modalDescription(__('cruds.admin_ctl.approve_desc'))
                    ->modalSubmitActionLabel(__('cruds.review.yes_and').__('cruds.admin_ctl.approve')),
                Action::make('published')
                    ->label(CourseStatusEnum::PUBLISHED->getLabel())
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

                    return $user->hasAnyRole([RolesEnum::ADMIN, RolesEnum::SUPER_ADMIN]) && $user->is_platform_staff;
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
            $user = Auth::user();

            if ($user && $user->is_platform_admin) {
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
                    $url = route('filament.admin.resources.courses.edit', $this->record->id);
                } else {
                    $url = '';
                }

                Mail::to($this->record->createdUser?->email)->send(new ReviewResult(
                    type: $this->record->type->getLabel(),
                    title: $this->record->name,
                    approved: $result,
                    comment: $result ? '內容不符合規範，請重新調整後再次提交審查。' : '系統會依照上架日期在平台上公開展示，感謝您的用心。',
                    reviewedAt: Carbon::now(),
                    reviewer: $user->name,
                    reviewUrl: $url
                ));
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

    protected function submitCourse(): void
    {

        Course::disableUpdatingEvent(true); // 暫時禁用 updating 事件
        try {
            // 1. 更新課程狀態為「審核中」
            $this->record->status = CourseStatusEnum::PENDING;
            $this->record->save();

            $submitter = $this->resolveAuthenticatedUserDetails();
            $detail = $this->record->detail;
            $overview = $detail ? $detail->slogan : '未知';

            Mail::to(config('project.review_email'))->send(new ContentReview(
                type: $this->record->type->getLabel(),
                title: $this->record->name,
                overview: $overview,
                submitterName: $submitter['name'],
                submitterEmail: $submitter['email'],
                submitterRole: $submitter['role'],
                submittedAt: Carbon::now(),
                reviewUrl: route('filament.admin.resources.courses.edit', $this->record->id)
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

    protected function beforeSave(): void
    {
        // dd($this->record, $this->record->getFirstMedia('course-cover'));
        $this->mediaUUID = $this->record->getFirstMedia('course-cover')?->uuid;
    }

    /**
     * 儲存前處理資料
     */
    public function mutateFormDataBeforeSave(array $data): array
    {

        if ($this->record->status != CourseStatusEnum::PENDING && $this->record->status != CourseStatusEnum::DRAFT && $this->record->status != CourseStatusEnum::ARCHIVE) {
            // 更新課程狀態為「審核中」
            $this->record->status = CourseStatusEnum::PENDING;

            $submitter = $this->resolveAuthenticatedUserDetails();
            $detail = $this->record->detail;
            $overview = $detail ? $detail->slogan : '未知';

            Mail::to(config('project.review_email'))->send(new ContentReview(
                type: $this->record->type->getLabel(),
                title: $this->record->name,
                overview: $overview,
                submitterName: $submitter['name'],
                submitterEmail: $submitter['email'],
                submitterRole: $submitter['role'],
                submittedAt: Carbon::now(),
                reviewUrl: route('filament.admin.resources.courses.edit', $this->record->id)
            ));

            Notification::make()
                ->warning()
                ->title('課程下架並進入審核階段')
                ->body('請重新確認課程審核進度!!')
                ->persistent()->send();
        }

        if ($data['isFree']) {
            $data['list_price'] = 0;
        }
        unset($data['isFree']);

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

            if ($this->record->status !== CourseStatusEnum::PUBLISHED) {
                $product->active = false;
            }

            $product->save();

            // 同步 tags（這裡要先取出 tag 名稱陣列）
            $tagNames = $this->record->tags->pluck('name')->toArray();
            $product->syncTags($tagNames);

            $detail = $this->record->detail;
            $description = $detail ? $detail->product_desc : '';
            $intro = $detail ? $detail->slogan : '';

            $product->productDetail()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'description' => $description,
                    'intro'       => $intro,
                ],
            );

            // 3. 檢查並處理圖片
            $media = $this->record->getFirstMedia('course-cover');

            if ($media && (! isset($this->mediaUUID) || $this->mediaUUID !== $media->uuid)) {
                // 刪除產品現有的圖片
                $productMedia = $product->getFirstMedia('product');

                if ($productMedia) {
                    $productMedia->delete();
                }

                try {
                    $disk = config('filament.default_filesystem_disk');
                    $storage = Storage::disk($disk);
                    $relativePath = $media->getPathRelativeToRoot();

                    // 檢查圖片是否存在
                    if (! $storage->exists($relativePath)) {
                        Log::error('課程圖片找不到：'.$media->file_name);

                        return;
                    }

                    // 根據儲存類型選擇對應方式
                    if (in_array($disk, ['local', 'public'])) {
                        // 本地檔案：使用 addMedia()
                        $newMedia = $product
                            ->addMedia($media->getPath())
                            ->preservingOriginal()
                            ->usingName($media->name)
                            ->usingFileName($media->file_name)
                            ->toMediaCollection('product');
                    } else {
                        // 雲端儲存（如 S3），使用 temporaryUrl() 抓圖
                        $temporaryUrl = $storage->temporaryUrl($relativePath, now()->addMinutes(10));

                        $newMedia = $product
                            ->addMediaFromUrl($temporaryUrl)
                            ->preservingOriginal()
                            ->usingName($media->name)
                            ->usingFileName($media->file_name)
                            ->toMediaCollection('product');
                    }

                    $newMedia->order_column = 1;
                    $newMedia->save();

                    // 記錄 UUID（可選，若你在前端需要避免重複複製）
                    $this->mediaUUID = $media->uuid;
                } catch (Exception $e) {
                    Log::channel('slack')->critical(
                        'EditCourse:afterSave:課程圖片Edit複製失敗：Course id:'.$this->record->id.', Product id:'.$product->id.', '.$e->getMessage()
                    );
                }
            }
        }

        $course = $this->record;
        $course->units()->update(['isFree' => $course->list_price == 0]);
        $units = $course->units()->get();

        // 過濾出需分攤的單元（非免費）
        //        $payableUnits = $units->filter(function ($unit) {
        //            return !is_null($unit->price) && $unit->price > 0;
        //        });
        //        //        dd($units, $payableUnits);
        //        if ($payableUnits->isEmpty()) {
        //            return; // 都是免費單元就不用處理
        //        }
        //
        //        $total = $course->list_price;
        //        $count = $payableUnits->count();
        //        $avg = intdiv($total, $count);
        //        $remainder = $total - ($avg * $count);
        //
        //        foreach ($payableUnits->values() as $index => $unit) {
        //            $unit->price = $avg;
        //
        //            // 把餘額加在最後一個
        //            if ($index === $count - 1) {
        //                $unit->price += $remainder;
        //            }
        //
        //            $unit->save();
        //        }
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

    protected function getSavedNotification(): ?Notification
    {
        if ($this->record->status === CourseStatusEnum::DRAFT) {
            return Notification::make()
                ->success()
                ->title('課程修改完成！')
                ->body('若完成課程編輯後請記得送審，以利後續上架流程。');
        }

        return Notification::make()
            ->success()
            ->title('課程修改完成！');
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
