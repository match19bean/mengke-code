<?php

namespace App\Filament\Resources\SerialUnits\Pages;

use App\Enums\PostStatusEnum;
use App\Enums\PostTypeEnum;
use App\Enums\SerialChapterTypeEnum;
use App\Filament\Forms\Components\PreviewPost;
use App\Filament\Forms\Components\StandardRichEditor;
use App\Filament\Resources\SerialChapters\Pages\ViewSerialChapter;
use App\Filament\Resources\Serials\Pages\ListSerials;
use App\Filament\Resources\Serials\Pages\ViewSerial;
use App\Filament\Resources\SerialUnits\SerialUnitsResource;
use App\Models\Post;
use App\Models\PostsCategory;
use App\Models\SerialChapter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * @property SerialChapter $record
 */
class CreateSerialUnits extends CreateRecord
{
    protected static string $resource = SerialUnitsResource::class;

    public int|string|null $chapterId = null;

    public int|string|null $serialId = null;

    /** @var array<int, string> */
    protected array $queryString = ['chapterId', 'serialId'];

    protected ?Post $draftPost = null;

    public function mount(int|string|null $chapterId = null, int|string|null $serialId = null): void
    {
        parent::mount();
        $this->chapterId = $chapterId ?? request()->get('chapter_id');
        $this->serialId = $serialId ?? request()->get('serial_id');
    }

    public function getBreadcrumbs(): array
    {

        return [
            ListSerials::getUrl()                                     => trans('cruds.serial.title'),
            ViewSerial::getUrl(['record' => $this->serialId])         => trans('cruds.serial.chapters.title').'列表',
            ViewSerialChapter::getUrl(['record' => $this->chapterId]) => trans('cruds.serial.fields.unit').'列表',
            null                                                      => '建立',
        ];
    }

    public function form(Schema $schema): Schema
    {
        /** @var SerialChapter|null $record */
        $record = $this->getRecord(); // SerialChapter 模型
        $isEditing = false;
        $isPublished = false;
        $isUnPublished = true;

        if ($record && $record->exists) {
            $isEditing = true;

            // 取得對應的文章
            $post = $record->post;

            if ($post && $post->active === PostStatusEnum::PUBLISHED) {
                $isPublished = true;
                $isUnPublished = false;
            }
        }

        $chapterId = request()->get('chapter_id');
        $serialId = request()->get('serial_id');
        $fileAttachmentDisk = config('filament.default_filesystem_disk');
        $fileAttachmentDirectory = 'tiptap-media';
        $fileAttachmentVisibility = (string) config('filesystems.disks.tiptap.visibility', 'private');

        return $schema
            ->components([
                Wizard::make([
                    Step::make('setting')
                        ->label(__('cruds.serial.step.setting'))
                        ->icon('ri-list-settings-line')
                        ->schema([
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(60)
                                    ->hint(__('cruds.serial.fields.title_hint'))
                                    ->hintColor('primary')
                                    ->label(__('cruds.serial.fields.unit_name'))
                                    ->default(function () {
                                        $chapterId = request()->get('chapter_id');

                                        if (! is_int($chapterId) && ! is_string($chapterId)) {
                                            return '第1' . trans('cruds.serial.chapters.unit');
                                        }

                                        $chapter = SerialChapter::find($chapterId);

                                        if (! $chapter instanceof SerialChapter) {
                                            return '第1' . trans('cruds.serial.chapters.unit');
                                        }

                                        //$chineseNumber = SerialService::numberToChinese($chapter->units()->count() + 1);
                                        //dd($chapter->units()->count() + 1);
                                        return trans('cruds.serial.chapters.unit', ['unit' => $chapter->units()->count() + 1]);
                                    }),
                                TextInput::make('price')
                                    ->label(__('cruds.serial.fields.price'))
                                    ->hint(__('cruds.serial.fields.price_hint'))
                                    ->hintColor('primary')
                                    ->required()
                                    ->numeric()
                                    ->maxLength(10)
                                    ->validationMessages([
                                        'max_digits' => '售價不得超過 10 位數',
                                    ])
                                    ->default(0),
                                DatePicker::make('start_date')
                                    ->label(__('cruds.serial.fields.start_date'))
                                    ->required()
                                    ->hint(trans('global.start_date_helper'))
                                    ->hintColor('primary')
                                    ->default(Carbon::now()),
                                Select::make('active')
                                    ->label(__('cruds.serial.fields.status'))
                                    ->options(PostStatusEnum::class)
                                    ->default(PostStatusEnum::DRAFT)
                                    ->disabled(),
                                Hidden::make('sort')
                                    ->required()
                                    ->default(999),
                                Hidden::make('parent_id')->default($chapterId),
                                Hidden::make('serial_id')->default($serialId),
                            ]),
                            SpatieTagsInput::make('tags')
                                ->label(trans('global.tags'))
                                ->hint(trans('global.tags_helper'))
                                ->hintColor('primary')
                                ->type('post'),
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
                                    $post = $this->getAttachmentPost();
                                    $media = $post->getMedia('tiptap-media')->firstWhere('uuid', $file);

                                    if ($media) {
                                        return $fileAttachmentVisibility === 'private'
                                            ? $media->getTemporaryUrl(now()->addMinutes(30)->endOfHour())
                                            : $media->getUrl();
                                    }

                                    $diskName = $fileAttachmentDisk === 'local' && $fileAttachmentVisibility === 'public'
                                        ? 'public'
                                        : $fileAttachmentDisk;

                                    $disk = Storage::disk($diskName);

                                    if ($fileAttachmentVisibility === 'private') {
                                        try {
                                            return $disk->temporaryUrl($file, now()->addMinutes(30)->endOfHour());
                                        } catch (\Throwable) {
                                            return null;
                                        }
                                    }

                                    return $disk->url($file);
                                })
                                ->saveUploadedFileAttachmentUsing(function (TemporaryUploadedFile $file) use ($fileAttachmentDisk, $fileAttachmentDirectory) {
                                    $post = $this->getAttachmentPost();
                                    $content = $file->get();

                                    if ($content === false) {
                                        return null;
                                    }

                                    $media = $post->addMediaFromString($content)
                                        ->usingFileName(Str::ulid() . '.' . $file->getClientOriginalExtension())
                                        ->usingName(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                                        ->toMediaCollection($fileAttachmentDirectory, $fileAttachmentDisk);

                                    return $media->uuid;
                                })
                                ->columnSpanFull(),
                            PreviewPost::make('preview')
                                ->label('預覽')
                                ->disabled(),
                        ]),
                ])->columnSpanFull()
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                    	@if($isPublished)<span class="text-danger-500 font-bold px-3">這篇文章已經發布，保存後文章會下架並重新審核上架!!</span>@endif
                        <x-filament::button
                            type="submit"
                            size="md">保存</x-filament::button>
                    BLADE, ['isEditing' => $isEditing, 'isUnPublished' => $isUnPublished, 'isPublished' => $isPublished]))),
            ]);
    }

    /**
     * 儲存前處理資料
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $post = $this->getAttachmentPost()->refresh();
        $post->title = $data['title'];
        $post->type = PostTypeEnum::SERIAL;
        $post->active = PostStatusEnum::DRAFT;
        $post->posts_category_id = PostsCategory::where('name', '連載')->value('id') ?? 1; // 預設分類 ID
        $post->content = $data['content'];
        $post->start_date = $data['start_date'];
        $post->sort = $data['sort'];
        $post->save();

        $data['post_id'] = $post->id;
        $data['type'] = SerialChapterTypeEnum::UNIT;

        unset($data['start_date'], $data['content'], $data['active']);

        return $data;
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

    protected function getAttachmentPost(): Post
    {
        if ($this->draftPost instanceof Post) {
            return $this->draftPost;
        }

        $this->draftPost = new Post();
        $this->draftPost->title = '';
        $this->draftPost->type = PostTypeEnum::SERIAL;
        $this->draftPost->start_date = now()->format('Y-m-d');
        $this->draftPost->active = PostStatusEnum::DRAFT;
        $this->draftPost->posts_category_id = PostsCategory::where('name', '連載')->value('id') ?? 1;
        $this->draftPost->save();

        return $this->draftPost;
    }
}
