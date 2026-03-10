<?php

namespace App\Filament\Resources\Courses;

use App\Enums\CourseStatusEnum;
use App\Enums\CourseTypeEnum;
use App\Enums\LangEnum;
use App\Filament\Forms\Components\StandardRichEditor;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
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
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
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

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string | \BackedEnum | null $navigationIcon = 'ri-book-shelf-fill';
    protected static string | \UnitEnum | null $navigationGroup = '課程管理';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Course');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.course.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $companyId = $user?->company_id;

        $isPublished = false;
        /** @var Course|null $record */
        $record = $schema->getRecord();

        if ($record && ($record->status != CourseStatusEnum::DRAFT && $record->status != CourseStatusEnum::PENDING)) {
            $isPublished = true;
        }

        return $schema
            ->components([
                Wizard::make([
                    Step::make('basic')
                        ->label(__('cruds.course.step.basic'))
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
                            ])->visible($isSuperAdmin),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                TextInput::make('name')
                                    ->label(__('cruds.course.fields.name'))
                                    ->required()
                                    ->hint(trans('cruds.posts.fields.length_helper'))
                                    ->hintColor('primary')
                                    ->maxLength(50)
                                    ->columnSpan(1),
                                TextInput::make('title')
                                    ->label(__('cruds.course.fields.title'))
                                    ->hint(trans('cruds.posts.fields.length_helper'))
                                    ->hintColor('primary')
                                    ->maxLength(50)
                                    ->columnSpan(1),
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Select::make('category_id')
                                    ->required()
                                    ->label(__('cruds.course.fields.category'))
                                    ->relationship(
                                        'category', // 關聯方法名稱
                                        'name',     // 顯示欄位
                                        function ($query) {
                                            $query->valid();
                                        }
                                    ),
                                Select::make('lang')
                                    ->label(__('cruds.course.fields.language'))
                                    ->required()
                                    ->options(LangEnum::class)
                                    ->default(LangEnum::ZH_TW),
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Select::make('teacher_id')
                                    ->label(__('cruds.course.fields.teacher'))
                                    ->required()
                                    ->relationship('teacher', 'name'),
                                Select::make('status')
                                    ->label(__('cruds.course.fields.status'))
                                    ->options(CourseStatusEnum::class)
                                    ->default(CourseStatusEnum::DRAFT)
                                    ->disabled(),
                            ]),
                            SpatieMediaLibraryFileUpload::make('img')
                                ->required()
                                ->hint(trans('cruds.posts.fields.cover_helper'))
                                ->hintColor('primary')
                                ->label(trans('cruds.course.fields.cover'))
                                ->columnSpan(2)
                                ->collection('course-cover'),
                            SpatieTagsInput::make('tags')
                                ->label(trans('cruds.course.fields.tags'))
                                ->type('course')
                                ->hint(trans('global.tags_helper'))
                                ->hintColor('primary')
                                ->columnSpanFull(),
                        ]),
                    Step::make('details')
                        ->label(__('cruds.course.step.details'))
                        ->icon('ri-slideshow-view')
                        ->schema([
                            Fieldset::make('課程詳細資訊')
                                ->relationship('detail')
                                // ->description('Prevent abuse by limiting the number of requests per period')
                                ->schema([
                                    Tabs::make('Tabs')
                                        ->tabs([
                                            Tab::make('desc')
                                                ->label(__('cruds.course.fields.description'))
                                                ->icon('ri-draft-line')
                                                ->schema([
                                                    TextInput::make('slogan')
                                                        ->label(__('cruds.course.fields.slogan')),
                                                    TextInput::make('product_desc')
                                                        ->label(__('cruds.course.fields.product_desc')),
                                                    StandardRichEditor::make('description')
                                                        ->label(__('cruds.course.fields.description'))
                                                        ->required()
                                                        ->json()
                                                        ->columnSpanFull(),
                                                ]),
                                            Tab::make('questions')
                                                ->label(__('cruds.course.step.questions'))
                                                ->icon('ri-question-answer-line')
                                                ->schema([
                                                    Repeater::make('faq')
                                                        ->label(__('cruds.course.step.questions'))
                                                        ->schema([
                                                            TextInput::make('question')
                                                                ->label(__('cruds.course.fields.question'))
                                                                ->maxLength(255)
                                                                ->required()
                                                                ->live(),
                                                            StandardRichEditor::make('answer')
                                                                ->label(__('cruds.course.fields.answer'))
                                                                ->required(fn (Get $get, $state): bool => $get('question') != null)
                                                                ->json(),
                                                        ])
                                                        ->defaultItems(0)
                                                        ->collapsed()
                                                        ->addActionLabel(__('cruds.course.add_question'))
                                                        ->itemLabel(fn (array $state): ?string => $state['question'] ?? null),
                                                ]),
                                            Tab::make('materials')
                                                ->label(__('cruds.course.step.materials'))
                                                ->icon('ri-question-answer-line')
                                                ->schema([
                                                    SpatieMediaLibraryFileUpload::make('materials')
                                                        ->label(__('cruds.course.fields.materials'))
                                                        ->hint(__('cruds.course.fields.materials_hint'))
                                                        ->hintColor('primary')
                                                        ->multiple()
                                                        ->reorderable()
                                                        ->collection('materials'),
                                                ]),
                                        ])->columnSpanFull(),
                                ]),
                        ]),
                    Step::make('setting')
                        ->label(__('cruds.course.step.setting'))
                        ->icon('ri-shopping-cart-line')
                        ->schema([
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Toggle::make('isFree')
                                    ->label('免費課程')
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
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([

                                TextInput::make('list_price')
                                    ->label(__('cruds.course.fields.list_price'))
                                    ->required()
                                    ->numeric()
                                    ->maxValue(999999)
                                    ->default(0)
                                    ->live()
                                    ->disabled(fn (callable $get) => $get('isFree')),
                                Placeholder::make('convert_duration')
                                    ->label(__('cruds.course.fields.duration'))
                                    ->content(function ($record) {
                                        if (! $record || ! $record->duration || $record->duration <= 0) {
                                            return '0 分';
                                        }

                                        $totalMinutes = $record->duration;

                                        // 小於 1 分鐘也當 1 分
                                        if ($totalMinutes < 1) {
                                            return '1 分';
                                        }

                                        $hours = floor($totalMinutes / 60);
                                        $minutes = $totalMinutes % 60;

                                        return ($hours > 0 ? "{$hours} 小時 " : '')."{$minutes} 分";
                                    }),

                                //                                Forms\Components\TextInput::make('sales_price')
                                //                                    ->label(__('cruds.course.fields.sales_price'))
                                //                                    ->required()
                                //                                    ->numeric()
                                //                                    ->default(0),
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 3,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                DatePicker::make('publish_date')
                                    ->label(__('cruds.course.fields.publish_date'))
                                    ->hint(trans('cruds.course.fields.publish_date_hint'))
                                    ->hintColor('primary')
                                    ->required(),
                                DatePicker::make('start_date')
                                    ->label(__('cruds.course.fields.start_date'))
                                    ->hint(trans('cruds.course.fields.start_date_hint'))
                                    ->hintColor('primary')
                                    ->required(),
                                DatePicker::make('end_date')
                                    ->label(__('cruds.course.fields.end_date'))
                                    ->nullable()
                                    ->after('start_date')
                                    ->hint(trans('cruds.course.fields.end_date_hint'))
                                    ->hintColor('primary'),
                            ]),
                        ]),
                ])->skippable()->columnSpanFull()
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                    @if($isPublished)<span class="text-danger-500 font-bold px-3">這堂課程已經發布，修改後課程會下架並重新審核上架!!</span>@endif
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
                TextColumn::make('teacher.name')
                    ->label(__('cruds.course.fields.teacher'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('cruds.course.fields.name'))
                    ->searchable()
                    ->url(function (Course $record): string {
                        return  route('platform.courses.show', ['course' => $record->ulid]);

                    })
                    ->openUrlInNewTab()
                    ->extraAttributes(['class' => 'underline'])
                    ->icon('heroicon-o-link')
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary'),
                TextColumn::make('title')
                    ->label(__('cruds.course.fields.title'))
                    ->wrap()
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label(__('cruds.course.fields.category'))
                    ->sortable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('lang')
                    ->label(__('cruds.course.fields.language'))
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),
                TextColumn::make('duration')
                    ->label(__('cruds.course.fields.duration'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('units')
                    ->label(__('cruds.course.fields.units'))
                    ->numeric()
                    ->sortable(),
                //                Tables\Columns\TextColumn::make('list_price')
                //                    ->label(__('cruds.course.fields.list_price'))
                //                    ->numeric()
                //                    ->sortable(),
                //                Tables\Columns\TextColumn::make('sales_price')
                //                    ->label(__('cruds.course.fields.sales_price'))
                //                    ->numeric()
                //                    ->sortable(),
                TextColumn::make('start_date')
                    ->label(__('cruds.course.fields.start_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('cruds.course.fields.end_date'))
                    ->date()
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('cruds.course.fields.status'))
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state->color() ?? 'gray')
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('cruds.course.fields.status'))
                    ->options(CourseStatusEnum::class)
                    ->placeholder('請選擇課程狀態篩選'),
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
            'index'  => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit'   => EditCourse::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Course>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Course> $builder */
        $builder = parent::getEloquentQuery();
        $builder->where('type', CourseTypeEnum::COURSE)->latest();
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
