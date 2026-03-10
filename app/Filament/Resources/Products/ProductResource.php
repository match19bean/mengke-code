<?php

namespace App\Filament\Resources\Products;

use App\Enums\ActiveEnum;
use App\Enums\LangEnum;
use App\Enums\ProductStyleEnum;
use App\Enums\ProductTerritoryEnum;
use App\Enums\ProductTypeEnum;
use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Resources\AudioBooks\Pages\EditAudioBook;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Jobs\UpdateEBookFileAndCacheJob;
use App\Jobs\ValidateEpubProductJob;
use App\Models\Category;
use App\Models\Installment;
use App\Models\Product;
use App\Services\EBook\EBookService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Component as Livewire;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-s-book-open';
    protected static string | \UnitEnum | null $navigationGroup = '商品管理';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Product');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.product.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.product.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isPlatformStaff = (bool) ($user?->is_platform_staff);
        $companyId = $user?->company_id;

        return $schema
            ->components(
                [
                    Wizard::make([
                        Step::make('main')
                            ->label('主要資料')
                            ->schema([
                                Hidden::make('id')
                                    ->default((string)Str::ulid()),
                                Select::make('company_id')
                                    ->label(trans('cruds.company.title'))
                                    ->required()
                                    ->relationship(name: 'company', titleAttribute: 'name')
                                    ->visible($isPlatformStaff)
                                    ->default($companyId)
                                    ->preload()
                                    ->afterStateUpdated(function (Set $set) {
                                        $set('installment_id', null);
                                    })->live(),
                                Select::make('type')
                                    ->label(trans('cruds.product.fields.type'))
                                    ->required()
                                    ->default(1)
                                    ->options([
                                        ProductTypeEnum::EPUB_FLOATING->value => ProductTypeEnum::EPUB_FLOATING->getLabel(),
                                        ProductTypeEnum::EPUB_FIXED->value    => ProductTypeEnum::EPUB_FIXED->getLabel(),
                                        ProductTypeEnum::POINT->value         => ProductTypeEnum::POINT->getLabel(),
                                    ])
                                    ->live()
                                    ->visibleOn('create'),
                                Select::make('type')
                                    ->label(trans('cruds.product.fields.type'))
                                    ->required()
                                    ->default(1)
                                    ->options(ProductTypeEnum::class)
                                    ->live()
                                    ->visibleOn('edit'),
                                TextInput::make('title')
                                    ->label(trans('cruds.product.fields.title'))
                                    ->required()
                                    ->maxLength(255)
                                    ->hint(trans('cruds.product.fields.title_helper'))
                                    ->columnSpan(2)
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('title', trim((string) $state))),
                                TextInput::make('eisbn')
                                    ->label(trans('cruds.product.fields.eisbn'))
                                    ->maxLength(15)
                                    ->required(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    })
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    })
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('eisbn', trim((string) $state))),
                                TextInput::make('isbn')
                                    ->label(trans('cruds.product.fields.isbn'))
                                    ->maxLength(15)
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value,
                                            ProductTypeEnum::AUDIO_BOOK->value
                                        ]);
                                    })
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('isbn', trim((string) $state))),
                                TextInput::make('number')
                                    ->label(trans('cruds.product.fields.number'))
                                    ->maxLength(50)
                                    ->required()
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('number', trim((string) $state))),
                                Select::make('style')
                                    ->label(trans('cruds.product.fields.style'))
                                    ->options(ProductStyleEnum::class)
                                    ->hint(trans('cruds.product.fields.style_hint'))
                                    ->required(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    })
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                                TextInput::make('subtitle')
                                    ->label(trans('cruds.product.fields.subtitle'))
                                    ->maxLength(255)
                                    ->hint(trans('cruds.product.fields.title_helper'))
                                    ->default(null)
                                    ->columnSpan(2)
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('subtitle', trim((string) $state))),
                                TextInput::make('original_title')
                                    ->label(trans('cruds.product.fields.original_title'))
                                    ->maxLength(255)
                                    ->hint(trans('cruds.product.fields.title_helper'))
                                    ->default(null)
                                    ->columnSpan(2)
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    })
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('original_title', trim((string) $state))),
                                DatePicker::make('publish_date')
                                    ->label(trans('cruds.product.fields.publish_date'))
                                    ->required()
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                                Select::make('lang')
                                    ->label(trans('cruds.product.fields.lang'))
                                    ->required()
                                    ->default(1)
                                    ->options(LangEnum::class)
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                                TextInput::make('list_price')
                                    ->label(trans('cruds.product.fields.list_price'))
                                    ->required()
                                    ->numeric(),
                                TextInput::make('paper_list_price')
                                    ->label(trans('cruds.product.fields.paper_list_price'))
                                    ->required()
                                    ->numeric()
                                    ->default(0)
                                    ->hint(trans('cruds.product.fields.paper_list_price_helper'))
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                                TextInput::make('word_count')
                                    ->label(fn (Get $get) => in_array(
                                        $get('type'),
                                        [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value,
                                        ]
                                    ) ? trans('cruds.product.fields.word_count') : trans('cruds.product.points'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->dehydrateStateUsing(fn ($state) => $state ?? 0)
                                    ->required(function (Get $get) {
                                        return in_array(
                                            $get('type'),
                                            [
                                                ProductTypeEnum::EPUB_FLOATING->value,
                                                ProductTypeEnum::EPUB_FIXED->value,
                                                ProductTypeEnum::POINT->value
                                            ]
                                        );
                                    })
                                    ->visible(function (Get $get) {
                                        return in_array(
                                            $get('type'),
                                            [
                                                ProductTypeEnum::EPUB_FLOATING->value,
                                                ProductTypeEnum::EPUB_FIXED->value,
                                                ProductTypeEnum::POINT->value
                                            ]
                                        );
                                    }),
                                DatePicker::make('start_date')
                                    ->label(trans('cruds.product.fields.start_date'))
                                    ->default(now())
                                    ->hint(trans('global.start_date_helper')),
                                DatePicker::make('end_date')
                                    ->label(trans('cruds.product.fields.end_date'))
                                    ->nullable()
                                    ->after('start_date')
                                    ->hint(trans('global.end_date_helper')),
                                Select::make('territory')
                                    ->label(trans('cruds.product.fields.territory'))
                                    ->required()
                                    ->default(ProductTerritoryEnum::WORLD)
                                    ->options(ProductTerritoryEnum::class)
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                                TextInput::make('preview')
                                    ->label(trans('cruds.product.fields.preview'))
                                    ->suffix('%')
                                    ->required()
                                    ->numeric()
                                    ->default(5)
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                                Toggle::make('ebook_tts_enabled')
                                    ->label(trans('cruds.product.fields.ebook_tts_enabled'))
                                    ->default(true)
                                    ->inline(false)
                                    ->visible(function (Get $get): bool {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                                Toggle::make('tax')
                                    ->label(trans('cruds.product.fields.tax'))
                                    ->required()
                                    ->default(false)
                                    ->inline(false),
                                Hidden::make('active')
                                    ->default(false)
                                    ->visible(! $isPlatformStaff),
                                Toggle::make('active')
                                    ->label(trans('global.active'))
                                    ->required()
                                    ->default(false)
                                    ->inline(false)
                                    ->visible(fn (Get $get): bool => $isPlatformStaff && ! in_array(
                                        $get('type'),
                                        [ProductTypeEnum::COURSE->value, ProductTypeEnum::AUDIO_BOOK->value]
                                    )),
                                SpatieMediaLibraryFileUpload::make('img')
                                    ->label(trans('cruds.product.fields.img'))
                                    ->columnSpan(2)
                                    ->collection('product')
                                    ->maxFiles(1)
                                    ->acceptedFileTypes(['image/*']),
                                SpatieTagsInput::make('tags')
                                    ->label(trans('global.tags'))
                                    ->hint(trans('global.tags_hint'))
                                    ->type('product')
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
                                    ->dehydrateStateUsing(fn (?array $state): ?array => empty($state) ? null : $state),
                                Select::make('installment_id')
                                    ->label(trans('cruds.product.fields.installment_id'))
                                    ->relationship(name: 'installment', titleAttribute: 'name')
                                    ->options(function (Get $get) {
                                        return Installment::where('company_id', $get('company_id'))->valid()->pluck(
                                            'name',
                                            'id'
                                        );
                                    })
                                    ->columnSpanFull()
                                    ->visible(function (Get $get) {
                                        return in_array($get('type'), [
                                            ProductTypeEnum::EPUB_FLOATING->value,
                                            ProductTypeEnum::EPUB_FIXED->value
                                        ]);
                                    }),
                            ])
                            ->completedIcon('heroicon-m-hand-thumb-up'),
                        Step::make('img')
                            ->label('商品描述')
                            ->schema([
                                Group::make()
                                    ->relationship('productDetail')
                                    ->schema([
                                        SimpleRichEditor::make('intro')
                                            ->label(trans('cruds.productDetail.fields.intro'))
                                            ->required()
                                            ->json()
                                            ->columnSpanFull(),
                                        SimpleRichEditor::make('description')
                                            ->label(trans('cruds.productDetail.fields.description'))
                                            ->required()
                                            ->json()
                                            ->columnSpanFull(),
                                        SimpleRichEditor::make('recommendation')
                                            ->label(trans('cruds.productDetail.fields.recommendation'))
                                            ->json()
                                            ->columnSpanFull(),
                                        SimpleRichEditor::make('contents')
                                            ->label(trans('cruds.productDetail.fields.contents'))
                                            ->json()
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpan(2)
                            ])
                            ->completedIcon('heroicon-m-hand-thumb-up'),
                        Step::make('additional')
                            ->label('補充資料')
                            ->schema([
                                Repeater::make('categoryProducts')
                                    ->relationship()
                                    ->label('已設定' . trans('cruds.category.title'))
                                    ->schema([
                                        Select::make('category_id')
                                            ->label('')
                                            ->relationship(name: 'category', titleAttribute: 'name')
                                            ->getOptionLabelFromRecordUsing(
                                                function (Category $record, Livewire $livewire): string {
                                                    if ($livewire instanceof EditProduct) {
                                                        return (string) ($livewire->allCategories[$record->getKey()] ?? $record->name);
                                                    }

                                                    return (string) $record->name;
                                                }
                                            )
                                            ->required()
                                            ->disabled(),
                                    ])
                                    ->columns(1)
                                    ->columnSpanFull()
                                    ->orderColumn('sort')
                                    ->reorderable(true)
                                    ->reorderableWithDragAndDrop()
                                    ->addable(false)
                                    ->visibleOn('edit')
                                    ->deleteAction(
                                        function (Action $action) {
                                            return $action
                                                ->requiresConfirmation()
                                                ->modalDescription(
                                                    trans('Are you sure you want to delete this item?')
                                                );
                                        }
                                    )
                                    ->hint('可拖動項目調整排序，調整完成，請記得點選 保存')
                                    ->hintColor('primary'),
                                Repeater::make('create-category')
                                    ->label(trans('cruds.category.title'))
                                    ->schema([
                                        Select::make('lv1')
                                            ->label(trans('cruds.category.title'))
                                            ->options(
                                                Category::query()->where('parent_id', 1)->pluck('name', 'id')
                                            )
                                            ->live()
                                            ->dehydrated(false)
                                            ->afterStateUpdated(
                                                function (Set $set, ?string $state, ?string $old, Livewire $livewire) {
                                                    if (! $livewire instanceof EditProduct && ! $livewire instanceof CreateProduct) {
                                                        return;
                                                    }
                                                    $set('lv2', null);
                                                    $set('lv3', null);
                                                    if (isset($livewire->categories[$old])) {
                                                        unset($livewire->categories[$old]);
                                                    }
                                                    if (!is_null($state)) {
                                                        $livewire->categories[$state] = $state;
                                                        $livewire->categories['prev1'] = $state;
                                                    }
                                                }
                                            ),
                                        Select::make('lv2')
                                            ->label(trans('cruds.category.title'))
                                            ->options(
                                                fn (Get $get) => Category::query()->where(
                                                    'parent_id',
                                                    $get('lv1')
                                                )->pluck('name', 'id')
                                            )
                                            ->visible(
                                                fn (Get $get) => Category::query()->where(
                                                    'parent_id',
                                                    $get('lv1')
                                                )->count() >= 1
                                            )
//                                            ->required(
//                                                fn(Get $get) => Category::query()->where(
//                                                        'parent_id',
//                                                        $get('lv1')
//                                                    )->count() > 1
//                                            )
                                            ->live()
                                            ->dehydrated(false)
                                            ->afterStateUpdated(
                                                function (Set $set, ?string $state, ?string $old, Livewire $livewire) {
                                                    if (! $livewire instanceof EditProduct && ! $livewire instanceof CreateProduct) {
                                                        return;
                                                    }
                                                    $set('lv3', null);
                                                    if (isset($livewire->categories[$old])) {
                                                        unset($livewire->categories[$old]);
                                                    }
                                                    if (is_null($state)) {
                                                        //還原待儲存分類為上一層
                                                        if (isset($livewire->categories['prev1'])) {
                                                            $livewire->categories[$livewire->categories['prev1']] = $livewire->categories['prev1'];
                                                        }
                                                    } else {
                                                        $livewire->categories[$state] = $state;
                                                        $livewire->categories['prev2'] = $state;
                                                        unset($livewire->categories[$livewire->categories['prev1']]);
                                                    }
                                                }
                                            ),
                                        Select::make('lv3')
                                            ->label(trans('cruds.category.title'))
                                            ->options(
                                                fn (Get $get) => Category::query()->where(
                                                    'parent_id',
                                                    $get('lv2')
                                                )->pluck('name', 'id')
                                            )
                                            ->visible(
                                                fn (Get $get) => Category::query()->where(
                                                    'parent_id',
                                                    $get('lv2')
                                                )->count() >= 1
                                            )
//                                            ->required(
//                                                fn(Get $get) => Category::query()->where(
//                                                        'parent_id',
//                                                        $get('lv2')
//                                                    )->count() > 1
//                                            )
                                            ->dehydrated(false)
                                            ->afterStateUpdated(
                                                function (Set $set, ?string $state, ?string $old, Livewire $livewire) {
                                                    if (! $livewire instanceof EditProduct && ! $livewire instanceof CreateProduct) {
                                                        return;
                                                    }
                                                    if (isset($livewire->categories[$old])) {
                                                        unset($livewire->categories[$old]);
                                                    }
                                                    if (is_null($state)) {
                                                        //還原待儲存分類為上一層
                                                        if (isset($livewire->categories['prev2'])) {
                                                            $livewire->categories[$livewire->categories['prev2']] = $livewire->categories['prev2'];
                                                        }
                                                    } else {
                                                        $livewire->categories[$state] = $state;
                                                        unset($livewire->categories[$livewire->categories['prev2']]);
                                                    }
                                                }
                                            ),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull()
                                    ->dehydrated(false)
                                    ->reorderable(false)
                                    ->deleteAction(
                                        function (Action $action) {
                                            return $action
                                                ->requiresConfirmation()
                                                ->modalDescription(
                                                    trans('Are you sure you want to delete this item?')
                                                )
                                                ->before(function ($state, array $arguments, Livewire $livewire) {
                                                    if (! $livewire instanceof EditProduct && ! $livewire instanceof CreateProduct) {
                                                        return;
                                                    }
                                                    if (isset(
                                                        $state[$arguments['item']],
                                                        $state[$arguments['item']]['categories'],
                                                        $state[$arguments['item']]['categories'][0]
                                                    )
                                                        && $state[$arguments['item']]['categories'][0]) {
                                                        unset($livewire->categories[$state[$arguments['item']]['categories'][0]]);
                                                    }
                                                });
                                        }
                                    )
                                    ->hint('增加商品分類完成，請先點選 保存，再到已設定' . trans('cruds.category.title') . '調整排序')
                                    ->hintColor('primary'),
                            ]),
                    ])
                        ->submitAction(
                            new HtmlString(
                                Blade::render(
                                    <<<BLADE
                                        <x-filament::button
                                            type="submit"
                                            size="sm"
                                        >
                                            保存
                                        </x-filament::button>
                                    BLADE
                                )
                            )
                        )
                        ->columns(2)
                        ->columnSpanFull()
                        ->skippable(static function (string $operation, $livewire): bool {
                            $visibleOperation = 'edit';
                            if ($visibleOperation === $operation || $livewire instanceof $visibleOperation) {
                                return true;
                            }
                            return false;
                        })
                        ->persistStepInQueryString(),
                ]
            );
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $isPlatformAdmin = (bool) ($user?->is_platform_admin);
        $isPlatformStaff = (bool) ($user?->is_platform_staff);
        $canUpdateProduct = (bool) ($user?->can('Update:Product'));

        return $table
            ->columns(
                [
                    TextColumn::make('company.name')
                        ->label(trans('cruds.product.fields.company_id'))
                        ->visible($isSuperAdmin || $isPlatformAdmin)
                        ->sortable(),
                    TextColumn::make('id')
                        ->label(trans('cruds.product.fields.id'))
                        //https 環境才會生效
                        ->copyable()
                        ->copyMessage(trans('global.copied'))
                        ->copyMessageDuration(1500)
                        ->icon('ri-file-copy-2-line')
                        ->iconPosition(IconPosition::After)
                        ->iconColor('primary')
                        ->searchable()
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('title')
                        ->label(trans('cruds.product.fields.title'))
                        ->url(function (Product $record): string {
                            $record->loadMissing('audio_book', 'course');
                            return match($record->type) {
                                ProductTypeEnum::AUDIO_BOOK => $record->audio_book ? route('platform.audios.show', ['audio' => $record->audio_book->ulid]) : route('platform.book.show', ['product' => $record->getKey()]),
                                ProductTypeEnum::COURSE     => $record->course ? route('platform.courses.show', ['course' => $record->course->ulid]) : route('platform.book.show', ['product' => $record->getKey()]),
                                default                     => route('platform.book.show', ['product' => $record->getKey()])
                            };
                        })
                        ->openUrlInNewTab()
                        ->extraAttributes(['class' => 'underline'])
                        ->icon('heroicon-o-link')
                        ->iconPosition(IconPosition::After)
                        ->iconColor('primary')
                        ->wrap()
                        ->searchable(),
                    TextColumn::make('type')
                        ->label(trans('cruds.product.fields.type'))
                        ->badge(),
                    TextColumn::make('list_price')
                        ->label(trans('cruds.product.fields.list_price'))
                        ->numeric()
                        ->sortable(),
                    TextColumn::make('start_date')
                        ->label(trans('cruds.product.fields.start_date'))
                        ->dateTime('Y-m-d')
                        ->sortable(),
                    TextColumn::make('end_date')
                        ->label(trans('cruds.product.fields.end_date'))
                        ->dateTime('Y-m-d')
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                    ViewColumn::make('file-status')
                        ->label('檔案狀態')
                        ->view('filament.tables.columns.file-status')
                        ->alignment(Alignment::Center)
                        ->extraAttributes(['class' => 'min-w-[140px] align-middle'])
                        ->openUrlInNewTab(),
                    ViewColumn::make('contributors')
                        ->label(trans('cruds.productContributor.count'))
                        ->view('filament.tables.columns.contributor-count')
                        ->url(function (Product $record): string {
                            return ViewProduct::getUrl(['record' => $record->getKey()]);
                        })
                        ->alignment(Alignment::Center)
                        ->extraAttributes(['class' => 'min-w-[120px]']),
                    TextColumn::make('epub_validation_summary')
                        ->label('檢核摘要')
                        ->state(fn (Product $product): string => self::resolveValidationSummary($product))
                        ->tooltip(fn (Product $product): ?string => self::resolveValidationTooltip($product))
                        ->limit(20)
                        ->toggleable(isToggledHiddenByDefault: true),
                    ToggleColumn::make('active')
                        ->label(trans('cruds.product.fields.active'))
                        ->disabled(
                            fn (Product $product): bool => (!($canUpdateProduct && $isPlatformStaff))
                            || in_array($product->type, [ProductTypeEnum::COURSE, ProductTypeEnum::AUDIO_BOOK])
                            || (! self::isActiveValue($product->active) && self::isActivationBlocked($product))
                        )
                        ->tooltip(fn (Product $product): ?string => self::resolveActivationBlockedReason($product))
                        ->visible(fn (): bool => ($canUpdateProduct && $isPlatformStaff)),
                    //name 不可重複 active 所以選擇其他不顯示欄位
                    TextColumn::make('word_count')
                        ->label(trans('cruds.product.fields.active'))
                        ->badge()
                        ->formatStateUsing(fn (Product $product): string => $product->active == 1 ? '審核通過' : '待審核')
                        ->visible(fn (): bool => !($canUpdateProduct && $isPlatformStaff)),
                    TextColumn::make('created_at')
                        ->label(trans('global.created_at'))
                        ->dateTime('Y-m-d H:i')
                        ->sortable()
                        ->wrap(),
                    TextColumn::make('eisbn')
                        ->label(trans('cruds.product.fields.eisbn'))
                        ->searchable()
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('isbn')
                        ->label(trans('cruds.product.fields.isbn'))
                        ->searchable()
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('number')
                        ->label(trans('cruds.product.fields.number'))
                        ->searchable()
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('createdUser.name')
                        ->label(trans('global.created_by'))
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('updatedUser.name')
                        ->label(trans('global.updated_by'))
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('updated_at')
                        ->label(trans('global.updated_at'))
                        ->dateTime('Y-m-d H:i')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(),
                    TextColumn::make('sort')
                        ->label(trans('global.sort'))
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]
            )
            ->filters([
                SelectFilter::make('company_id')
                    ->relationship('company', 'name')
                    ->label(trans('cruds.product.fields.company_id'))
                    ->preload()
                    ->visible($isPlatformStaff),
                SelectFilter::make('active')
                    ->label(trans('global.active'))
                    ->options(ActiveEnum::class)
                    ->preload()
                    ->visible($isPlatformStaff),
//                SelectFilter::make('active')
//                    ->label('狀態')
//                    ->options([0 => '待審核', 1 => '審核通過'])
//                    ->preload()
//                    ->visible(! $isPlatformStaff),
                SelectFilter::make('epub_validation_result')
                    ->label('EPUB最終結果')
                    ->options([
                        'passed'    => '通過',
                        'failed'    => '不通過',
                        'unchecked' => '未檢核',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (! is_string($value) || $value === '') {
                            return $query;
                        }

                        $epubTypes = [ProductTypeEnum::EPUB_FLOATING, ProductTypeEnum::EPUB_FIXED];
                        $query->whereIn('type', $epubTypes);

                        return match ($value) {
                            'passed'    => $query->whereHas('ebook', fn (Builder $ebookQuery): Builder => $ebookQuery->where('validation_status', 'passed')),
                            'failed'    => $query->whereHas('ebook', fn (Builder $ebookQuery): Builder => $ebookQuery->whereIn('validation_status', ['failed', 'error'])),
                            'unchecked' => $query->where(function (Builder $builder): void {
                                $builder->whereDoesntHave('ebook')
                                    ->orWhereHas('ebook', function (Builder $ebookQuery): void {
                                        $ebookQuery->whereNull('validation_status')
                                            ->orWhereIn('validation_status', ['not_checked', 'running']);
                                    });
                            }),
                            default => $query,
                        };
                    }),
                Filter::make('epub_validation_finished_at')
                    ->label('EPUB檢核時間')
                    ->schema([
                        DatePicker::make('epub_validation_from')->label('檢核時間（起）'),
                        DatePicker::make('epub_validation_until')->label('檢核時間（迄）'),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->query(function (Builder $query, array $data): Builder {
                        $from = $data['epub_validation_from'] ?? null;
                        $until = $data['epub_validation_until'] ?? null;

                        if (! $from && ! $until) {
                            return $query;
                        }

                        return $query
                            ->whereIn('type', [ProductTypeEnum::EPUB_FLOATING, ProductTypeEnum::EPUB_FIXED])
                            ->whereHas('ebook', function (Builder $ebookQuery) use ($from, $until): void {
                                if ($from) {
                                    $ebookQuery->whereDate('validation_finished_at', '>=', $from);
                                }

                                if ($until) {
                                    $ebookQuery->whereDate('validation_finished_at', '<=', $until);
                                }
                            });
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['epub_validation_from'] ?? null) {
                            $indicators[] = Indicator::make('EPUB檢核時間(起):'.Carbon::parse($data['epub_validation_from'])->toDateString())
                                ->removeField('epub_validation_from');
                        }

                        if ($data['epub_validation_until'] ?? null) {
                            $indicators[] = Indicator::make('EPUB檢核時間(迄):'.Carbon::parse($data['epub_validation_until'])->toDateString())
                                ->removeField('epub_validation_until');
                        }

                        return $indicators;
                    }),
                Filter::make('start_date')
                    ->schema([
                        DatePicker::make('start_date_from')->label(trans('cruds.product.fields.start_date') . trans('global.date_from')),
                        DatePicker::make('start_date_until')->label(trans('cruds.product.fields.start_date') .trans('global.date_until')),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['start_date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('start_date', '>=', $date),
                            )
                            ->when(
                                $data['start_date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('start_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['start_date_from'] ?? null) {
                            $indicators[] = Indicator::make(trans('cruds.product.fields.start_date') . trans('global.date_from') . ':' . Carbon::parse($data['start_date_from'])->toDateString())
                                ->removeField('start_date_from');
                        }
                        if ($data['start_date_until'] ?? null) {
                            $indicators[] = Indicator::make(trans('cruds.product.fields.start_date') . trans('global.date_until') . ':' . Carbon::parse($data['start_date_until'])->toDateString())
                                ->removeField('start_date_until');
                        }
                        return $indicators;
                    }),
                Filter::make('end_date')
                    ->schema([
                        DatePicker::make('end_date_from')->label(trans('cruds.product.fields.end_date') . trans('global.date_from')),
                        DatePicker::make('end_date_until')->label(trans('cruds.product.fields.end_date') .trans('global.date_until')),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['end_date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('end_date', '>=', $date),
                            )
                            ->when(
                                $data['end_date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('end_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['end_date_from'] ?? null) {
                            $indicators[] = Indicator::make(trans('cruds.product.fields.end_date') . trans('global.date_from') . ':' . Carbon::parse($data['end_date_from'])->toDateString())
                                ->removeField('end_date_from');
                        }
                        if ($data['end_date_until'] ?? null) {
                            $indicators[] = Indicator::make(trans('cruds.product.fields.end_date') . trans('global.date_until') . ':' . Carbon::parse($data['end_date_until'])->toDateString())
                                ->removeField('end_date_until');
                        }
                        return $indicators;
                    }),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('created_from')->label(trans('global.created_at') . trans('global.date_from')),
                        DatePicker::make('created_until')->label(trans('global.created_at') .trans('global.date_until')),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['created_from'] ?? null) {
                            $indicators[] = Indicator::make(trans('global.created_at') . trans('global.date_from') . ':' . Carbon::parse($data['created_from'])->toDateString())
                                ->removeField('created_from');
                        }
                        if ($data['created_until'] ?? null) {
                            $indicators[] = Indicator::make(trans('global.created_at') . trans('global.date_until') . ':' . Carbon::parse($data['created_until'])->toDateString())
                                ->removeField('created_until');
                        }
                        return $indicators;
                    }),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->filtersFormWidth(Width::Medium)
            ->filtersFormColumns(2)
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->url(function (Product $record): string {
                            $record->loadMissing('audio_book', 'course');
                            return match($record->type) {
                                ProductTypeEnum::AUDIO_BOOK => $record->audio_book ? EditAudioBook::getUrl(['record' => $record->audio_book->id]) : route('platform.book.show', ['product' => $record->getKey()]),
                                ProductTypeEnum::COURSE     => $record->course ? EditCourse::getUrl(['record' => $record->course->id]) : route('platform.book.show', ['product' => $record->getKey()]),
                                default                     => EditProduct::getUrl(['record' => $record->getKey()])
                            };
                        }),
                    //                    RelationManagerAction::make()
                    //                        ->label(trans('cruds.productContributor.title'))
                    //                        ->relationManager(ProductContributorsRelationManager::make()),
                    Action::make('add-to-item')
                        ->label(function (Product $product) {
                            $item = trans('cruds.account.functions.bookshelf');
                            if ($product->type === ProductTypeEnum::COURSE) {
                                $item = trans('cruds.account.functions.lessons');
                            }
                            return trans('global.add') . $item;
                        })
                        ->icon('ri-book-shelf-line')
                        ->action(function (Product $product) use ($user, $isPlatformStaff) {
                            if (! $isPlatformStaff || ! $user) {
                                return;
                            }

                            $attachedIds = $user->products()->pluck('products.id')->toArray();
                            if (! in_array($product->id, $attachedIds)) {
                                $user->products()->attach(
                                    $product->id,
                                    ['order_number' => 'admin', 'product_type' => $product->type->value, 'created_by' => $user->getKey(), 'created_at' => now()]
                                );
                                $msg = '加入完成';
                            } else {
                                $item = trans('cruds.account.functions.bookshelf');
                                if ($product->type === ProductTypeEnum::COURSE) {
                                    $item = trans('cruds.account.functions.lessons');
                                }
                                $msg = '已存在' . $item;
                            }

                            Cache::forget('account_stats_' . $user->getKey());
                            Notification::make()->success()->title($msg)->icon('heroicon-o-check')->send();
                        })
                        ->requiresConfirmation()
                        ->visible($isPlatformStaff),
                    Action::make('revalidate-epub')
                        ->label('重新檢核 EPUB')
                        ->icon('heroicon-o-shield-check')
                        ->requiresConfirmation()
                        ->action(function (Product $product) use ($isPlatformStaff): void {
                            if (! $isPlatformStaff || ! self::isEpubType($product)) {
                                return;
                            }

                            $connection = (string) config('project.epub_validation.queue_connection', 'redis-long-running');
                            $queue = (string) config('project.epub_validation.queue_name', 'long-running-queue');

                            ValidateEpubProductJob::dispatch((string) $product->getKey(), 'manual')
                                ->onConnection($connection)
                                ->onQueue($queue);

                            Notification::make()
                                ->success()
                                ->title('已排程 EPUB 檢核')
                                ->body('系統將在背景重新檢核此商品。')
                                ->send();
                        })
                        ->visible(fn (Product $product): bool => $isPlatformStaff && self::isEpubType($product)),
                    Action::make('enable-epub-auto-activation')
                        ->label('恢復自動上架')
                        ->icon('heroicon-o-arrow-path')
                        ->requiresConfirmation()
                        ->action(function (Product $product) use ($isPlatformStaff): void {
                            if (! $isPlatformStaff || ! self::isEpubType($product)) {
                                return;
                            }

                            $product->update([
                                'epub_auto_activation_enabled' => true,
                            ]);

                            Notification::make()
                                ->success()
                                ->title('已恢復 EPUB 自動上架')
                                ->body('後續檢核與快取完成後，系統可自動上架。')
                                ->send();
                        })
                        ->visible(fn (Product $product): bool => $isPlatformStaff
                            && self::isEpubType($product)
                            && ! ((bool) ($product->epub_auto_activation_enabled ?? true))),
                    Action::make('force-activate-epub')
                        ->label('強制上架 EPUB')
                        ->icon('heroicon-o-bolt')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Product $product) use ($isSuperAdmin, $isPlatformStaff): void {
                            if (! $isPlatformStaff || ! $isSuperAdmin || ! self::isEpubType($product)) {
                                return;
                            }

                            app()->instance('epub.force_activation', true);

                            try {
                                $product->update([
                                    'active' => ActiveEnum::TRUE,
                                ]);

                                Notification::make()
                                    ->success()
                                    ->title('已強制上架 EPUB')
                                    ->body('此操作由 Super Admin 覆寫檢核門禁。')
                                    ->send();
                            } finally {
                                app()->forgetInstance('epub.force_activation');
                            }
                        })
                        ->visible(fn (Product $product): bool => $isPlatformStaff
                            && $isSuperAdmin
                            && self::isEpubType($product)
                            && ! self::isActiveValue($product->active)),
                    Action::make('reset-cache')
                        ->label('更新檔案狀態')
                        ->icon('ri-refresh-line')
                        ->requiresConfirmation()
                    ->schema([
                        Toggle::make('force_rebuild')
                            ->label('強制重新建置')
                            ->helperText('新上傳的 EPUB 需勾選以生成 pkg/manifest/chunks/dek。既有商品通常不需要（會刪除快取並重建，耗時較久）')
                            ->default(function (Product $product) {
                                $product->loadMissing(['ebook', 'company']);

                                $eisbn = $product->getEbookEisbn();
                                $storagePath = $product->getEbookStoragePath();
                                if ($eisbn === '' || $storagePath === '') {
                                    return true;
                                }
                                $diskName = config('epub-reader.storage.disk');
                                $disk = \Illuminate\Support\Facades\Storage::disk($diskName);

                                $base = trim($storagePath, '/');
                                if ($base !== '') {
                                    $base .= '/';
                                }
                                $base .= $eisbn;

                                $pkgExists = $disk->exists($base . '/' . $eisbn . '.pkg.json');
                                $manifestExists = $disk->exists($base . '/' . $eisbn . '.manifest.json');
                                $dekExists = $disk->exists($base . '/' . $eisbn . '.dek');

                                return !$pkgExists || !$manifestExists || !$dekExists;
                            }),
                    ])
                        ->action(function (array $data, Product $product) use ($isPlatformStaff) {
                            if (! $isPlatformStaff) {
                                return;
                            }

                            $product->ebook
                                ? $product->ebook()->update([
                                    'location'    => null,
                                    'total_pages' => null,
                                ])
                                : $product->ebook()->create([
                                    'location'    => null,
                                    'total_pages' => null,
                                ]);

                            $forceRebuild = (bool) ($data['force_rebuild'] ?? false);

                            UpdateEBookFileAndCacheJob::dispatch(
                                prodId: (string) $product->id,
                                isDailyCheck: true,
                                forceRebuild: $forceRebuild,
                            )
                                ->onConnection('redis-long-running')
                                ->onQueue('long-running-queue');

                            Notification::make()
                                ->success()
                                ->title($forceRebuild ? '已排程完整重建' : '已排程更新')
                                ->body('系統將在背景更新檔案狀態與快取。')
                                ->icon('heroicon-o-check')
                                ->send();
                        })
                        ->visible(function (Product $product) use ($isPlatformStaff) {
                            return ($isPlatformStaff)
                            && in_array($product->type, [ProductTypeEnum::EPUB_FLOATING, ProductTypeEnum::EPUB_FIXED]);
                        }),
                    Action::make('reset-cover')
                        ->label('抓取電子書封面')
                        ->icon('ri-refresh-line')
                        ->requiresConfirmation()
                        ->action(function (Product $product) use ($isPlatformStaff) {
                            if (! $isPlatformStaff) {
                                return;
                            }

                            $status = app(EBookService::class)->setEpub($product)->resetCoverFromEpub();

                            if ($status === EBookService::COVER_RESET_SUCCESS) {
                                Notification::make()
                                    ->success()
                                    ->title('封面更新完成')
                                    ->icon('heroicon-o-check')
                                    ->send();

                                return;
                            }

                            if ($status === EBookService::COVER_RESET_NOT_FOUND) {
                                Notification::make()
                                    ->info()
                                    ->title('找不到可用封面（cover-image/檔名）')
                                    ->icon('heroicon-o-information-circle')
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->danger()
                                ->title('封面更新失敗，已保留原封面')
                                ->icon('heroicon-o-exclamation-circle')
                                ->send();
                        })
                        ->visible(function (Product $product) use ($isPlatformStaff) {
                            return ($isPlatformStaff)
                                && in_array($product->type, [ProductTypeEnum::EPUB_FLOATING, ProductTypeEnum::EPUB_FIXED])
                                && $product->ebook;
                        }),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ])
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('revalidate-failed-epub')
                        ->label('重新檢核 EPUB')
                        ->icon('heroicon-o-shield-check')
                        ->requiresConfirmation()
                        ->action(function (EloquentCollection $records) use ($isPlatformStaff): void {
                            if (! $isPlatformStaff) {
                                return;
                            }

                            $connection = (string) config('project.epub_validation.queue_connection', 'redis-long-running');
                            $queue = (string) config('project.epub_validation.queue_name', 'long-running-queue');
                            $dispatched = 0;

                            foreach ($records as $record) {
                                if (! $record instanceof Product || ! self::isEpubType($record)) {
                                    continue;
                                }

                                if (! in_array(self::resolveValidationStatusCode($record), ['failed', 'error', 'not_checked'], true)) {
                                    continue;
                                }

                                ValidateEpubProductJob::dispatch((string) $record->getKey(), 'manual')
                                    ->onConnection($connection)
                                    ->onQueue($queue);

                                $dispatched++;
                            }

                            Notification::make()
                                ->title($dispatched > 0 ? '已排程重新檢核' : '未選取可重檢的 EPUB')
                                ->body($dispatched > 0 ? "共 {$dispatched} 筆商品已進入檢核佇列。" : '請先篩選或勾選檢核失敗/未檢核的 EPUB 商品。')
                                ->success()
                                ->send();
                        })
                        ->visible($isPlatformStaff),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->poll('10s')
            ->recordUrl(
                fn (Model $record): ?string => null,
            )
            ->defaultSort('created_at', 'desc');
    }

    private static function isEpubType(Product $product): bool
    {
        return in_array($product->type, [ProductTypeEnum::EPUB_FLOATING, ProductTypeEnum::EPUB_FIXED], true);
    }

    private static function resolveValidationStatusCode(Product $product): string
    {
        if (! self::isEpubType($product)) {
            return 'not_applicable';
        }

        $status = (string) data_get($product, 'ebook.validation_status', '');

        if ($status === '') {
            return 'not_checked';
        }

        return $status;
    }

    private static function resolveValidationSummary(Product $product): string
    {
        if (! self::isEpubType($product)) {
            return '非 EPUB 商品';
        }

        $snapshot = is_array(data_get($product, 'ebook.validation_snapshot'))
            ? data_get($product, 'ebook.validation_snapshot')
            : [];

        if ($snapshot === []) {
            return '尚無檢核資料';
        }

        $segments = [];

        foreach (['tocOutcome' => 'TOC', 'spineOutcome' => 'Spine', 'metadataOutcome' => 'Metadata', 'manifestOutcome' => 'Manifest'] as $key => $label) {
            $value = (string) ($snapshot[$key] ?? '尚未檢測');
            $segments[] = $label.':'.$value;
        }

        return implode('；', $segments);
    }

    private static function resolveValidationTooltip(Product $product): ?string
    {
        $message = (string) data_get($product, 'ebook.validation_message', '');

        return $message !== '' ? $message : null;
    }

    private static function isActivationBlocked(Product $product): bool
    {
        if (! (bool) config('project.epub_validation.active_gate_enabled', true)) {
            return false;
        }

        if (! self::isEpubType($product)) {
            return false;
        }

        $status = self::resolveValidationStatusCode($product);
        $finalOutcome = (string) data_get($product->ebook?->validation_snapshot, 'finalVerifiedOutcome', '');
        $isPassed = $status === 'passed' || $finalOutcome === '通過';

        if ($isPassed) {
            return false;
        }

        $blockPending = (bool) config('project.epub_validation.block_pending', true);

        if (! $blockPending && in_array($status, ['not_checked', 'running'], true)) {
            return false;
        }

        return true;
    }

    private static function resolveActivationBlockedReason(Product $product): ?string
    {
        if (self::isActiveValue($product->active)) {
            return null;
        }

        if (! self::isActivationBlocked($product)) {
            return null;
        }

        return 'EPUB 檢核尚未通過，無法啟用商品。';
    }

    private static function isActiveValue(mixed $value): bool
    {
        if ($value instanceof ActiveEnum) {
            return $value === ActiveEnum::TRUE;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true'], true);
        }

        return false;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit'   => EditProduct::route('/{record}/edit'),
            'view'   => ViewProduct::route('/{record}'),
        ];
    }

    /**
     * @return Builder<Product>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Product> $builder */
        $builder = parent::getEloquentQuery()->with([
            'ebook',
            'audio_book' => function ($query) {
                $query->withCount(['chapters', 'units']);
            },
            'course' => function ($query) {
                $query->withCount(['chapters', 'units']);
            },
        ]);
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);

        $user = auth()->user();
        if ($user && ! $user->is_platform_staff) {
            $builder->where('company_id', $user->company_id);
        }

        return $builder;
    }
}
