<?php

namespace App\Filament\Resources\News;

use App\Enums\ActiveEnum;
use App\Filament\Forms\Components\StandardRichEditor;
use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
use App\Models\NewsCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-newspaper';
    protected static string | \UnitEnum | null $navigationGroup = '消息管理';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return ($user->is_platform_staff || $user->company?->slug === 'yunwu')
            && $user->can('ViewAny:News');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.news.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.news.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isPlatformStaff = (bool) ($user?->is_platform_staff);
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $companyId = $user?->company_id;

        return $schema
            ->components([
                Select::make('company_id')
                    ->label(trans('cruds.company.title'))
                    ->required()
                    ->relationship(name: 'company', titleAttribute: 'name')
                    ->visible($isPlatformStaff)
                    ->default($companyId)
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function (Set $set) {
                        $set('news_category_id', null);
                    }),
                Select::make('news_category_id')
                    ->label(trans('cruds.news.fields.news_category_id'))
                    ->required()
                    ->placeholder(
                        fn (Get $get): string => empty($get('company_id'))
                            ? trans('global.please_select_first') . trans('cruds.company.title')
                            : trans('global.please_select')
                    )
                    ->options(function (Get $get) {
                        return NewsCategory::where('company_id', $get('company_id'))->valid()->pluck('name', 'id');
                    })
                    ->live()
                    ->afterStateUpdated(function (Set $set) {
                        $set('extra', null);
                    }),
                Select::make('extra')
                    ->label(trans('cruds.news.fields.extra_employee_id'))
                    ->visible(function (Get $get): bool {
                        $categoryId = $get('news_category_id');

                        if ($categoryId === null) {
                            return false;
                        }

                        $category = NewsCategory::query()->find($categoryId);

                        return $category instanceof NewsCategory && $category->name === '最新消息' && (int)$get('company_id') === 2;
                    })
                    ->required(function (Get $get): bool {
                        $category = NewsCategory::query()
                            ->where('company_id', $get('company_id'))
                            ->where('name', '團隊成員')
                            ->first();

                        if (! $category instanceof NewsCategory) {
                            return false;
                        }

                        return News::query()->where('company_id', $get('company_id'))
                            ->where('news_category_id', $category->id)
                            ->count() > 0;
                    })
                    ->placeholder(
                        fn (Get $get): string => empty($get('news_category_id'))
                            ? trans('global.please_select_first') . trans('cruds.company.title')
                            : trans('global.please_select')
                    )
                    ->options(function (Get $get) {
                        $category = NewsCategory::query()
                            ->where('company_id', $get('company_id'))
                            ->where('name', '團隊成員')
                            ->first();

                        if (! $category instanceof NewsCategory) {
                            return collect();
                        }

                        return News::query()->where('company_id', $get('company_id'))
                            ->where('news_category_id', $category->id)
                            ->pluck('title', 'id');
                    }),
                TextInput::make('title')
                    ->label(trans('cruds.news.fields.title'))
                    ->required()
                    ->hint(__('cruds.news.fields.title_helper'))
                    ->hintColor('primary')
                    ->columnSpan(2)
                    ->maxLength(200),
                StandardRichEditor::make('content')
                    ->label(trans('cruds.news.fields.content'))
                    ->required()
                    ->json()
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('img')
                    ->label(trans('cruds.news.fields.img'))
                    ->hint(__('cruds.news.fields.img_helper'))
                    ->hintColor('primary')
                    ->collection('news')
                    ->imageEditor()
                    ->openable()
                    ->image()
                    ->imageCropAspectRatio(fn (Get $get) => $get('company_id') === 5 ? '1280' : null)
                    ->imageResizeTargetWidth(fn (Get $get) => $get('company_id') === 5 ? '1280' : null)
                    ->imageResizeTargetHeight(fn (Get $get) => $get('company_id') === 5 ? '768' : null)
                    ->columnSpanFull(),
                DatePicker::make('start_date')
                    ->label(trans('global.start_date'))
                    ->required()
                    ->default(now())
                    ->hint(trans('global.start_date_helper'))
                    ->hintColor('primary'),
                DatePicker::make('end_date')
                    ->label(trans('global.end_date'))
                    ->nullable()
                    ->after('start_date')
                    ->afterOrEqual('start_date')
                    ->hint(trans('global.end_date_helper'))
                    ->hintColor('primary'),
                TextInput::make('slug')
                    ->label(trans('cruds.news.fields.slug'))
                    ->nullable()
                    ->maxLength(100)
                    ->default(null)
                    ->unique(News::class, 'slug')
                    ->visible($isSuperAdmin),
                Toggle::make('active')
                    ->label(trans('global.active'))
                    ->required()
                    ->default(true)
                    ->inline(false),
                TextInput::make('sort')
                    ->label(trans('global.sort'))
                    ->required()
                    ->numeric()
                    ->default(function (Get $get) {
                        return News::where('company_id', $get('company_id'))->max('sort') + 1;
                    })
                    ->hidden(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $canUpdateNews = (bool) ($user?->can('Update:News'));

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('company.name')
                    ->label(trans('cruds.company.title'))
                    ->visible($isSuperAdmin)
                    ->sortable(),
                TextColumn::make('title')
                    ->label(trans('cruds.news.fields.title'))
                    ->url(function (News $record): string {
                        $companyId = (int) $record->company_id;

                        return match($companyId) {
                            2       => route('jenny.news.show', ['id' => $record->id]),
                            3       => route('yunwu.news.show', ['id' => $record->id]),
                            default => empty($record->slug)
                                ? route('platform.news.show.id', ['news' => $record->id])
                                : route('platform.news.show.slug', ['slug' => $record->slug])
                        };
                    })
                    ->openUrlInNewTab()
                    ->extraAttributes(['class' => 'underline'])
                    ->icon('heroicon-o-link')
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary')
                    ->wrap()
                    ->wrap()
                    ->searchable(),
                TextColumn::make('newsCategory.name')
                    ->label(trans('cruds.news.fields.news_category_id'))
                    ->badge(),
                TextColumn::make('start_date')
                    ->label(trans('global.start_date'))
                    ->date('Y-m-d')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(trans('global.end_date'))
                    ->date()
                    ->sortable(),
                ToggleColumn::make('active')
                    ->label(trans('cruds.news.fields.active'))
                    ->disabled(fn (): bool => ! $canUpdateNews),
                TextColumn::make('createdUser.name')
                    ->label(trans('global.created_by'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(trans('global.created_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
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

            ])
            ->defaultSort('id', 'desc')
            ->reorderable('sort')
            ->filters([
                SelectFilter::make('company')
                    ->relationship('company', 'name')
                    ->label(trans('cruds.company.title'))
                    ->preload()
                    ->visible($isSuperAdmin),
                SelectFilter::make('active')
                    ->label(trans('cruds.news.fields.active'))
                    ->options(ActiveEnum::class)
                    ->preload()
                    ->default(),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListNews::route('/'),
            'create' => CreateNews::route('/create'),
            'edit'   => EditNews::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<News>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<News> $builder */
        $builder = parent::getEloquentQuery();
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
