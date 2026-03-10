<?php

namespace App\Filament\Resources\Categories;

use App\Enums\ActiveEnum;
use App\Filament\Pages\BindCategoryProduct;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Services\Products\ProductCategoryService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Session;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-s-bars-3';
    protected static string | \UnitEnum | null $navigationGroup = '商品管理';
    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return ($user->is_super_admin || $user->is_platform_admin)
            && $user->can('ViewAny:Category');
    }

    public static function getNavigationUrl(): string
    {
        return static::getUrl('index', [
            'filters[parent_id][value]' => 1,
            'filters[active][value]'    => 1,
        ]);
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.category.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.category.title');
    }

    public static function form(Schema $schema): Schema
    {
        $filter = [];
        $urlArray = parse_url(url()->previous());
        $parentId = 0;
        if (!app()->environment('testing') || isset($urlArray['query'])) {
            if (isset($urlArray['query'])) {
                parse_str($urlArray['query'], $filter);
                $parentId = isset($filter['filters'], $filter['filters']['parent_id'],$filter['filters']['parent_id']['value']) ? (int)$filter['filters']['parent_id']['value'] : null;
            }
        }
        return $schema
             ->components([
                 Select::make('parent_id')
                     ->label(trans('cruds.category.fields.parent_id'))
                     ->required()
                     ->default($parentId)
                     ->options(ProductCategoryService::getAllProductCategory(1)),
                 TextInput::make('name')
                     ->label(trans('cruds.category.fields.name'))
                     ->required()
                     ->maxLength(255),
                 Toggle::make('active')
                     ->label(trans('global.active'))
                     ->required()
                     ->default(true)
                     ->inline(false),
             ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $canUpdateCategory = (bool) ($user?->can('Update:Category'));
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextInputColumn::make('name')
                    ->label(trans('cruds.category.fields.name'))
                    ->rules(['required', 'max:255'])
                    ->searchable()
                    ->afterStateUpdated(function ($record, $state) {
                        ProductCategoryService::resetCategoryProductCache();
                    })
                    ->disabled(fn (): bool => ! $canUpdateCategory),
                ToggleColumn::make('active')
                    ->label(trans('cruds.news.fields.active'))
                    ->disabled(fn (): bool => ! $canUpdateCategory),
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
            ->reorderable('sort')
            ->filters([
                SelectFilter::make('active')
                    ->label(trans('global.active'))
                    ->options(ActiveEnum::class)
                    ->preload()
                    ->default(),
                Filter::make('parent_id')
                    ->schema([
                        TextInput::make('value')
                            ->label(trans('cruds.category.fields.parent_id'))
                            ->integer()
                            ->default(1)
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['value'],
                                fn (Builder $query, $date): Builder => $query->where('parent_id', $data),
                            );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        return null;
                    }),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->persistFiltersInSession()
            ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->extraAttributes(
                        fn () => $isSuperAdmin ? [] : ['class' => 'hidden']
                    ),
            )
            ->recordActions([
                Action::make('sub-category')
                    ->label(
                        fn (Category $record) => trans('cruds.category.subCategory')
                            . '(' . Category::query()->where('parent_id', $record->id)->where('active', 1)->count() . ')'
                    )
                    ->url(
                        fn (Category $record): string => CategoryResource::getUrl(
                            'index'
                        ) . '?filters[active][value]=1&filters[parent_id][value]=' . $record->id
                    ),
                Action::make('addOrRemoveProd')
                    ->label(fn (Category $record) => trans('cruds.category.addOrRemoveProd')
                    . '(' . $record->loadMissing('products')->products->count() . ')')
                    ->action(function (Category $record) {
                        Session::put('categoryId', $record->id);
                        Session::put('previousUrl', url()->previous());
                        return redirect(BindCategoryProduct::getUrl());
                    }),
                DeleteAction::make()
                    ->after(function () {
                        ProductCategoryService::resetCategoryProductCache();
                    }),
                RestoreAction::make(),
            ])
            ->toolbarActions([]);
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
            'index'  => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit'   => EditCategory::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Category>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Category> $query */
        $query = parent::getEloquentQuery();

        return $query
//            ->withoutGlobalScopes([
//                SoftDeletingScope::class,
//            ])
            ->orderBy('sort');
    }
}
