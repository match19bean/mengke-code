<?php

namespace App\Filament\Resources\SerialUnits\Pages;

use App\Enums\PostStatusEnum;
use App\Enums\RolesEnum;
use App\Filament\Forms\Components\PreviewPost;
use App\Filament\Forms\Components\StandardRichEditor;
use App\Filament\Resources\SerialChapters\Pages\ViewSerialChapter;
use App\Filament\Resources\Serials\Pages\ListSerials;
use App\Filament\Resources\Serials\Pages\ViewSerial;
use App\Filament\Resources\SerialUnits\SerialUnitsResource;
use App\Models\Post;
use App\Models\SerialChapter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * @property SerialChapter $record
 */
class EditSerialUnits extends EditRecord
{
    protected static string $resource = SerialUnitsResource::class;

    public function getBreadcrumbs(): array
    {
        /** @var SerialChapter $record */
        $record = $this->getRecord();
        $serialId = $record->serial_id ?? $record->serial?->id;
        $chapterId = $record->chapter?->id;

        $breadcrumbs = [
            ListSerials::getUrl() => '專欄連載',
        ];

        if ($serialId) {
            $breadcrumbs[ViewSerial::getUrl(['record' => $serialId])] = '卷列表';
        }

        if ($chapterId) {
            $breadcrumbs[ViewSerialChapter::getUrl(['record' => $chapterId])] = '章列表';
        }

        $breadcrumbs[null] = '編輯';

        return $breadcrumbs;
    }

    public function form(Schema $schema): Schema
    {
        $post = $this->getPost();

        $isPublished = $post?->active === PostStatusEnum::PUBLISHED;

        $chapterId = request()->get('chapter_id');
        $serialId = request()->get('serial_id');
        $fileAttachmentDisk = config('filament.default_filesystem_disk');
        $fileAttachmentDirectory = 'tiptap-media';
        $fileAttachmentVisibility = (string) config('filesystems.disks.tiptap.visibility', 'public');

        return $schema->components([
            Wizard::make([
                Step::make('setting')
                    ->label(__('cruds.serial.step.setting'))
                    ->icon('ri-list-settings-line')
                    ->schema([
                        Grid::make(['sm' => 1, 'md' => 2])->schema([
                            TextInput::make('title')
                                ->required()
                                ->maxLength(60)
                                ->hint(__('cruds.serial.fields.title_hint'))
                                ->hintColor('primary')
                                ->label(__('cruds.serial.fields.unit_name'))
                                ->afterStateHydrated(fn ($component) => $component->state($this->getPost()?->title)),
                            TextInput::make('price')
                                ->label(__('cruds.serial.fields.price'))
                                ->hint(__('cruds.serial.fields.price_hint'))
                                ->hintColor('primary')
                                ->required()
                                ->numeric()
                                ->maxLength(10)
                                ->validationMessages([
                                    'max_digits' => '售價不得超過 10 位數',
                                ]),
                            DatePicker::make('start_date')
                                ->label(__('cruds.serial.fields.start_date'))
                                ->required()
                                ->hint(trans('global.start_date_helper'))
                                ->hintColor('primary')
                                ->afterStateHydrated(function (DatePicker $component) {
                                    $post = $this->getPost();
                                    if ($post) {
                                        $component->state($post->start_date);
                                    }
                                }),
                            Select::make('active')
                                ->label(__('cruds.serial.fields.status'))
                                ->options(PostStatusEnum::class)
                                ->disabled()
                                ->afterStateHydrated(function (Select $component) {
                                    $post = $this->getPost();
                                    if ($post) {
                                        $component->state($post->active);
                                    }
                                }),
                            Hidden::make('sort')
                                ->required()
                                ->default(999),
                            Hidden::make('parent_id')->default($chapterId),
                            Hidden::make('serial_id')->default($serialId),
                        ]),
                        SpatieTagsInput::make('tags')
                            ->type('post')
                            ->label(trans('global.tags'))
                            ->hint(trans('global.tags_helper'))
                            ->hintColor('primary')
                            ->afterStateHydrated(function (SpatieTagsInput $component) {
                                $post = $this->getPost();
                                if ($post) {
                                    $component->state($post->tags->pluck('name')->toArray());
                                }
                            }),
                    ]),
                Step::make('edit')
                    ->label(__('cruds.serial.step.content'))
                    ->icon('ri-edit-2-line')
                    ->schema([
                        StandardRichEditor::make('content')
                            ->label(__('cruds.serial.fields.content'))
                            ->required()
                            ->json()
                            ->fileAttachmentsDisk($fileAttachmentDisk)
                            ->fileAttachmentsDirectory($fileAttachmentDirectory)
                            ->fileAttachmentsVisibility($fileAttachmentVisibility)
                            ->getFileAttachmentUrlUsing(function (string $file) use ($fileAttachmentDisk, $fileAttachmentVisibility) {
                                $post = $this->getPost();
                                $attribute = $post?->getRichContentAttribute('content');
                                $provider = $attribute?->getFileAttachmentProvider();

                                $url = $provider?->getFileAttachmentUrl($file);

                                if ($url) {
                                    return $url;
                                }

                                $diskName = $fileAttachmentDisk === 'local' && $fileAttachmentVisibility === 'public'
                                    ? 'public'
                                    : $fileAttachmentDisk;

                                $disk = Storage::disk($diskName);

                                try {
                                    if (! $disk->exists($file)) {
                                        return null;
                                    }
                                } catch (\Throwable) {
                                    return null;
                                }

                                if ($fileAttachmentVisibility === 'private') {
                                    try {
                                        return $disk->temporaryUrl($file, now()->addMinutes(30)->endOfHour());
                                    } catch (\Throwable) {
                                        return null;
                                    }
                                }

                                return $disk->url($file);
                            })
                            ->saveUploadedFileAttachmentUsing(function (TemporaryUploadedFile $file) use ($fileAttachmentDisk, $fileAttachmentVisibility, $fileAttachmentDirectory) {
                                $post = $this->getPost();
                                $attribute = $post?->getRichContentAttribute('content');
                                $provider = $attribute?->getFileAttachmentProvider();

                                if ($provider) {
                                    return $provider->saveUploadedFileAttachment($file);
                                }

                                $diskName = $fileAttachmentDisk === 'local' && $fileAttachmentVisibility === 'public'
                                    ? 'public'
                                    : $fileAttachmentDisk;

                                $storeMethod = $fileAttachmentVisibility === 'public' ? 'storePublicly' : 'store';

                                return $file->{$storeMethod}($fileAttachmentDirectory, $diskName);
                            })
                            ->afterStateHydrated(function (StandardRichEditor $component) {
                                $post = $this->getPost()?->refresh();
                                if ($post && $post->content) {
                                    $component->state($post->content);
                                }
                            }),
                        PreviewPost::make('preview')->label('預覽')->disabled()->live(),
                    ]),
            ])->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                @if($isPublished)
                    <span class="text-danger-500 font-bold px-3">文章已發佈，修改後將重新送審</span>
                @endif
                <x-filament::button type="submit" size="md">儲存變更</x-filament::button>
            BLADE, ['isPublished' => $isPublished])))->columnSpanFull(),
        ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $post = $this->getPost();

        if ($post) {
            $post->title = $data['title'];
            $post->content = $data['content'];
            $post->start_date = $data['start_date'];
            $post->active = PostStatusEnum::DRAFT;
            $post->save();

            if (! empty($data['tags']) && is_array($data['tags'])) {
                $post->syncTagsWithType($data['tags'], 'post');
            }
        }

        unset($data['content'], $data['start_date'], $data['tags'], $data['active']);

        return $data;
    }

    protected function alterStatus(PostStatusEnum $status): void
    {
        $post = $this->getPost();
        if (! $post) {
            return;
        }

        Post::disableUpdatingEvent(true);
        try {
            if (Auth::user()?->hasRole(RolesEnum::SUPER_ADMIN) ?? false) {
                $post->active = $status;
                $post->save();

                Notification::make()->success()->title('狀態已強制更新')->send();
            } else {
                Notification::make()->danger()->title('沒有權限執行此操作')->send();
            }
        } finally {
            Post::disableUpdatingEvent(false);
        }
    }

    protected function reviewPost(bool $approved): void
    {
        $post = $this->getPost();
        if (! $post) {
            return;
        }

        Post::disableUpdatingEvent(true);
        try {
            $post->active = $approved
                ? ($post->start_date <= now() ? PostStatusEnum::PUBLISHED : PostStatusEnum::VERIFIED)
                : PostStatusEnum::DRAFT;

            $post->save();

            Notification::make()
                ->{$approved ? 'success' : 'danger'}()
                ->title($approved ? '審核通過，等待上架' : '文章已退回')
                ->send();
        } finally {
            Post::disableUpdatingEvent(false);
        }
    }

    protected function submitPost(): void
    {
        $post = $this->getPost();
        if (! $post) {
            return;
        }

        Post::disableUpdatingEvent(true);
        try {
            $post->active = PostStatusEnum::PENDING;
            $post->save();

            Notification::make()->success()->title('已送出審核')->send();
        } finally {
            Post::disableUpdatingEvent(false);
        }
    }

    protected function getHeaderActions(): array
    {
        $user = Auth::user();
        $isSuperAdmin = $user?->hasRole(RolesEnum::SUPER_ADMIN) ?? false;
        $canReview = $user?->hasAnyRole([RolesEnum::ADMIN, RolesEnum::SUPER_ADMIN]) ?? false;

        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),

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
                ->visible(fn (): bool => $isSuperAdmin),

            Action::make('submitPost')
                ->label('送出審核')
                ->icon('ri-send-plane-fill')
                ->color('primary')
                ->requiresConfirmation()
                ->action(fn () => $this->submitPost())
                ->visible(fn () => $this->getPost()?->active === PostStatusEnum::DRAFT),

            ActionGroup::make([
                Action::make('approve')
                    ->label('審核通過')
                    ->color('success')
                    ->icon('ri-check-line')
                    ->action(fn () => $this->reviewPost(true))
                    ->requiresConfirmation(),
                Action::make('reject')
                    ->label('退回修改')
                    ->color('danger')
                    ->icon('ri-close-line')
                    ->action(fn () => $this->reviewPost(false))
                    ->requiresConfirmation(),
            ])
                ->label(__('cruds.review.title'))
                ->icon('ri-pass-pending-line')
                ->color('primary')
                ->button()
                ->visible(
                    fn () => $this->getPost()?->active === PostStatusEnum::PENDING &&
                    $canReview
                ),
        ];
    }

    /**
     * 隱藏預設Form的儲存按鈕
     *
     * @return array|Action[]|ActionGroup[]
     */
    protected function getFormActions(): array
    {
        return [];
    }

    protected function getPost(): ?Post
    {
        /** @var SerialChapter $record */
        $record = $this->getRecord();
        $record->loadMissing('post');

        return $record->post;
    }

}
