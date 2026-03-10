<?php

namespace App\Filament\Resources\AudioBooks;

use App\Enums\AudioBookStatusEnum;
use App\Enums\CourseStatusEnum;
use App\Enums\CourseTypeEnum;
use App\Enums\LangEnum;
use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Forms\Components\StandardRichEditor;
use App\Filament\Resources\AudioBooks\Pages\CreateAudioBook;
use App\Filament\Resources\AudioBooks\Pages\EditAudioBook;
use App\Filament\Resources\AudioBooks\Pages\ListAudioBooks;
use App\Filament\Resources\Courses\RelationManagers\ChapterRelationManager;
use App\Models\Course;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AudioBookResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string | \BackedEnum | null $navigationIcon = 'ri-radio-line';

    protected static string | \UnitEnum | null $navigationGroup = '課程管理';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Course');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.audio.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $companyId = $user?->company_id;

        $isPublished = false;
        $record = $schema->getRecord();
        /** @var Course|null $record */
        if ($record && ($record->status != CourseStatusEnum::DRAFT && $record->status != CourseStatusEnum::PENDING)) {
            $isPublished = true;
        }

        return $schema
            ->components([
                Wizard::make([
                    Step::make('basic')
                        ->label(__('cruds.audio_book.step.basic'))
                        ->icon('ri-lightbulb-flash-line')
                        ->schema([
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Select::make('company_id')
                                    ->label(trans('cruds.company.title'))
                                    ->required()
                                    ->relationship(name: 'company', titleAttribute: 'name')
                                    ->visible($isSuperAdmin)
                                    ->default($companyId)
                                    ->preload()
                                    ->live(),
                                Hidden::make('type')->default(CourseTypeEnum::AUDIO_BOOK),
                                TextInput::make('name')
                                    ->label(__('cruds.audio_book.fields.name'))
                                    ->required()
                                    ->maxLength(100)
                                    ->columnSpan(1),
                                TextInput::make('title')
                                    ->label(__('cruds.audio_book.fields.title'))
                                    ->required()
                                    ->maxLength(100)
                                    ->columnSpan(1),
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Hidden::make('teacher_id')->default(0),
                                Hidden::make('category_id')->default(0),
                                Select::make('lang')
                                    ->label(__('cruds.audio_book.fields.language'))
                                    ->required()
                                    ->options(LangEnum::class)
                                    ->default(LangEnum::ZH_TW),
                                Select::make('status')
                                    ->label(__('cruds.audio_book.fields.status'))
                                    ->options(AudioBookStatusEnum::class)
                                    ->default(AudioBookStatusEnum::DRAFT)
                                    ->disabled(),
                                TextInput::make('isbn')
                                    ->label(trans('cruds.audio_book.isbn'))
                                    ->maxLength(15)
                                    ->afterStateHydrated(function (TextInput $component, ?Course $record): void {
                                        if ($record) {
                                            $record->loadMissing('product');
                                        }

                                        $component->state($record?->product?->isbn);
                                    })
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('isbn', trim((string) $state))),
                            ]),
                            SpatieMediaLibraryFileUpload::make('img')
                                ->required()
                                ->hint(__('cruds.posts.fields.cover_helper'))
                                ->hintColor('primary')
                                ->label(trans('cruds.course.fields.cover'))
                                ->columnSpan(2)
                                ->collection('product')
                                ->loadStateFromRelationshipsUsing(static function (SpatieMediaLibraryFileUpload $component, Course $record): void {
                                    $record->loadMissing('product.media');
                                    $media = $record->product?->getMedia('product') ?? collect();

                                    $component->rawState(
                                        $media->take(1)->mapWithKeys(fn (Media $item): array => [$item->uuid => $item->uuid])->toArray()
                                    );
                                })
                                ->getUploadedFileUsing(static function (SpatieMediaLibraryFileUpload $component, string $file): ?array {
                                    /** @var Course|null $record */
                                    $record = $component->getRecord();

                                    if (! $record) {
                                        return null;
                                    }

                                    $record->loadMissing('product.media');

                                    /** @var Media|null $media */
                                    $media = $record->product?->getRelationValue('media')?->firstWhere('uuid', $file);

                                    if (! $media) {
                                        return null;
                                    }

                                    $url = null;

                                    if ($component->getVisibility() === 'private') {
                                        $conversion = $component->getConversion();

                                        try {
                                            $url = $media->getTemporaryUrl(
                                                now()->addMinutes(30)->endOfHour(),
                                                (filled($conversion) && $media->hasGeneratedConversion($conversion)) ? $conversion : '',
                                            );
                                        } catch (\Throwable $exception) {
                                            // This driver does not support creating temporary URLs.
                                        }
                                    }

                                    if ($component->getConversion() && $media->hasGeneratedConversion($component->getConversion())) {
                                        $url ??= $media->getUrl($component->getConversion());
                                    }

                                    $url ??= $media->getUrl();

                                    return [
                                        'name' => $media->getAttributeValue('name') ?? $media->getAttributeValue('file_name'),
                                        'size' => $media->getAttributeValue('size'),
                                        'type' => $media->getAttributeValue('mime_type'),
                                        'url'  => $url,
                                    ];
                                })
                                ->saveRelationshipsUsing(static function (SpatieMediaLibraryFileUpload $component): void {
                                    /** @var Course $record */
                                    $record = $component->getRecord();
                                    $record->loadMissing('product');
                                    $product = $record->product;

                                    if ($product) {
                                        // Edit: 刪除已從表單移除的圖片
                                        $product->getMedia('product')
                                            ->whereNotIn('uuid', array_keys($component->getRawState() ?? []))
                                            ->each(fn (Media $media) => $media->delete());
                                    }

                                    $component->saveUploadedFiles();
                                })
                                ->saveUploadedFileUsing(static function (SpatieMediaLibraryFileUpload $component, TemporaryUploadedFile $file, Course $record): ?string {
                                    try {
                                        if (! $file->exists()) {
                                            return null;
                                        }
                                    } catch (\Throwable $exception) {
                                        return null;
                                    }

                                    $record->loadMissing('product');
                                    $product = $record->product;

                                    // Create: product 尚未建立，暫時儲存於 Course 的 course-cover，afterCreate 再複製至 Product
                                    $target = $product ?? $record;
                                    $collection = $product ? 'product' : 'course-cover';

                                    $contents = $file->get();
                                    if ($contents === false) {
                                        return null;
                                    }

                                    /** @var Media $media */
                                    $media = $target->addMediaFromString($contents)
                                        ->usingFileName($component->getUploadedFileNameForStorage($file))
                                        ->usingName($component->getMediaName($file) ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                                        ->toMediaCollection($collection);

                                    return $media->uuid;
                                }),
                            SpatieTagsInput::make('tags')
                                ->label(trans('cruds.audio_book.fields.tags'))
                                ->type('course')
                                ->hint(trans('global.tags_helper'))
                                ->hintColor('primary')
                                ->columnSpanFull(),
                            Repeater::make('video_links')
                                ->label('影片連結')
                                ->simple(
                                    TextInput::make('url')
                                        ->label('連結')
                                        ->url()
                                        ->maxLength(2048)
                                        ->required()
                                )
                                ->defaultItems(0)
                                ->reorderable()
                                ->reorderableWithDragAndDrop()
                                ->columnSpanFull()
                                ->hint('可拖動項目調整排序')
                                ->afterStateHydrated(function (Repeater $component, ?Course $record): void {
                                    if (! $record) {
                                        return;
                                    }

                                    $record->loadMissing('product');

                                    /** @var \App\Models\Product|null $product */
                                    $product = $record->product;

                                    if (! $product) {
                                        return;
                                    }

                                    $videoLinks = $product->video_links ?? [];

                                    if (empty($videoLinks)) {
                                        return;
                                    }

                                    // simple() 內部狀態格式為 [uuid => ['url' => value]]
                                    $component->state(
                                        collect($videoLinks)
                                            ->mapWithKeys(fn (string $url): array => [\Illuminate\Support\Str::uuid()->toString() => ['url' => $url]])
                                            ->toArray()
                                    );
                                }),
                        ]),
                    Step::make('detail')
                        ->label(__('cruds.audio_book.step.detail'))
                        ->icon('ri-info-i')
                        ->schema([
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                StandardRichEditor::make('intro')
                                    ->label(trans('cruds.productDetail.fields.intro'))
                                    ->columnSpanFull()
                                    ->json()
                                    ->afterStateHydrated(function ($component, string | array | null $state, ?Course $record): void {
                                        if (! $state && $record) {
                                            $record->loadMissing('product.productDetail');
                                            $state = $record->product?->productDetail?->intro;
                                        }

                                        if (! $state) {
                                            return;
                                        }

                                        $component->state($state);
                                    })
                                    ->live(onBlur: true, debounce: 1000),
                                SimpleRichEditor::make('description')
                                    ->label(trans('cruds.audio_book.fields.description'))
                                    ->columnSpanFull()
                                    ->json()
                                    ->afterStateHydrated(function ($component, string | array | null $state, ?Course $record): void {
                                        if (! $state && $record) {
                                            $record->loadMissing('product.productDetail');
                                            $state = $record->product?->productDetail?->description;
                                        }

                                        if (! $state) {
                                            return;
                                        }

                                        $component->state($state);
                                    }),
                            ]),
                        ]),
                    Step::make('setting')
                        ->label(__('cruds.audio_book.step.setting'))
                        ->icon('ri-shopping-cart-line')
                        ->schema([
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Toggle::make('isFree')
                                    ->label('免費')
                                    ->default(false)
                                    ->inline(false)
                                    ->live()
                                    ->afterStateHydrated(function (callable $set, $state, ?Course $record) {
                                        if ($record && $record->list_price == 0) {
                                            $set('isFree', true);
                                        } else {
                                            $set('isFree', false);
                                        }
                                    })
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if ($state) {
                                            $set('list_price', 0); // 勾起來 → 免費
                                        } else {
                                            $set('list_price', 99999); // 沒勾 → 可填價格
                                        }
                                    }),
                                Hidden::make('units')->default(0),
                                TextInput::make('list_price')
                                    ->label(__('cruds.audio_book.fields.list_price'))
                                    ->required()
                                    ->numeric()
                                    ->maxValue(999999)
                                    ->default(0)
                                    ->disabled(fn (callable $get) => $get('isFree')),
                                //                                Forms\Components\TextInput::make('sales_price')
                                //                                    ->label(__('cruds.audio_book.fields.sales_price'))
                                //                                    ->required()
                                //                                    ->numeric()
                                //                                    ->default(0),
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 3,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                DatePicker::make('publish_date')
                                    ->label(__('cruds.audio_book.fields.publish_date'))
                                    ->hint(trans('cruds.audio_book.fields.publish_date_hint'))
                                    ->hintColor('primary')
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(
                                        fn ($state, callable $set) => $set('start_date', $state)
                                    ),
                                Hidden::make('start_date')->required(),
                            ]),
                        ]),
                ])->skippable()->columnSpanFull()
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                    @if($isPublished)<span class="text-danger-500 font-bold px-3">有聲書已經發布，修改後有聲書會下架並重新審核上架!!</span>@endif
                        <x-filament::button
                                type="submit"
                                size="md">保存</x-filament::button>
                    BLADE, ['isPublished' => $isPublished]))),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->label(trans('cruds.company.title'))
                    ->visible($isSuperAdmin)
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('cruds.audio_book.fields.name'))
                    ->searchable()
                    ->url(function (Course $record): string {
                        $record->loadMissing('product');
                        $ulid = $record->product ? $record->product->id : $record->ulid;

                        return route('platform.audios.show', ['audio' => $ulid]);
                    })
                    ->openUrlInNewTab()
                    ->extraAttributes(['class' => 'underline'])
                    ->icon('heroicon-o-link')
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary'),
                TextColumn::make('title')
                    ->label(__('cruds.audio_book.fields.title'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('lang')
                    ->label(__('cruds.audio_book.fields.language'))
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),
                TextColumn::make('duration')
                    ->label(__('cruds.audio_book.fields.duration'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('units')
                    ->label(__('cruds.audio_book.fields.units'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('list_price')
                    ->label(__('cruds.audio_book.fields.list_price'))
                    ->numeric()
                    ->sortable(),
                //                Tables\Columns\TextColumn::make('sales_price')
                //                    ->label(__('cruds.audio_book.fields.sales_price'))
                //                    ->numeric()
                //                    ->sortable(),
                TextColumn::make('publish_date')
                    ->label(__('cruds.audio_book.fields.publish_date'))
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('cruds.audio_book.fields.status'))
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state->color() ?? 'gray')
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('cruds.audio_book.fields.status'))
                    ->options(CourseStatusEnum::class)
                    ->placeholder('請選擇狀態篩選'),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ChapterRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListAudioBooks::route('/'),
            'create' => CreateAudioBook::route('/create'),
            'edit'   => EditAudioBook::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Course>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Course> $builder */
        $builder = parent::getEloquentQuery();

        $builder->audioBooks()->latest()
            ->withoutGlobalScopes([
                //                SoftDeletingScope::class,
                'defaultCourse',
            ]);
        $user = auth()->user();

        if ($user && ! $user->is_platform_staff) {
            $builder->where('company_id', $user->company_id);
        }

        return $builder;
    }
}
