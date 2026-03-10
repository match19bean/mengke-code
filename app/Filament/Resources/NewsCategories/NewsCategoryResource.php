<?php

namespace App\Filament\Resources\NewsCategories;

use App\Enums\NewsCategoryTypeEnum;
use App\Filament\Resources\NewsCategories\Pages\CreateNewsCategory;
use App\Filament\Resources\NewsCategories\Pages\EditNewsCategory;
use App\Filament\Resources\NewsCategories\Pages\ListNewsCategories;
use App\Models\NewsCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NewsCategoryResource extends Resource
{
    protected static ?string $model = NewsCategory::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = '消息管理';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->is_super_admin && $user->can('ViewAny:NewsCategory');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.newsCategory.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.newsCategory.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company_id')
                    ->required()
                    ->relationship(name: 'company', titleAttribute: 'name')
                    ->label(trans('cruds.company.title'))
                    ->preload()
                    ->live()
                    ->afterStateUpdated(
                        fn (Set $set, Get $get) => $set(
                            'sort',
                            NewsCategory::where('company_id', $get('company_id'))->max('sort') + 1
                        )
                    ),
                TextInput::make('name')
                    ->required()
                    ->maxLength(20)
                    ->label(trans('cruds.newsCategory.fields.name')),
                Select::make('type')
                    ->label(trans('cruds.newsCategory.fields.type'))
                    ->options(NewsCategoryTypeEnum::class)
                    ->default(NewsCategoryTypeEnum::TEXT_LIST)
                    ->required(),
                Toggle::make('active')
                    ->required()
                    ->default(true)
                    ->label(trans('global.active'))
                    ->inline(false),
                Hidden::make('sort')
                    ->required()
                    ->label(trans('global.sort'))
                    ->default(function (Get $get) {
                        return NewsCategory::where('company_id', $get('company_id'))->max('sort') + 1;
                    }),
//                    ->live(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $canUpdateCategory = (bool) ($user?->can('Update:NewsCategory'));
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('company.name')
                    ->label(trans('cruds.company.title'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(trans('cruds.newsCategory.fields.name'))
                    ->searchable(),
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
            ->filters([
                SelectFilter::make('company')
                    ->relationship('company', 'name')
                    ->label(trans('cruds.company.title'))
                    ->preload()
                    ->visible($isSuperAdmin),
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
            ])
            ->reorderable('sort')
            ->defaultSort('sort');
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
            'index'  => ListNewsCategories::route('/'),
            'create' => CreateNewsCategory::route('/create'),
            'edit'   => EditNewsCategory::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<NewsCategory>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<NewsCategory> $query */
        $query = parent::getEloquentQuery();

        return $query->orderBy('sort')->orderBy('created_at', 'desc');
    }
}
