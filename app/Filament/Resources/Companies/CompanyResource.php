<?php

namespace App\Filament\Resources\Companies;

use App\Enums\CompanyTypeEnum;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string | \UnitEnum | null $navigationGroup = '帳號管理';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return trans('cruds.company.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.company.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->required()
                    ->label(trans('cruds.company.fields.type'))
                    ->options(CompanyTypeEnum::class)
                    ->default(CompanyTypeEnum::WEBSITE)
                    ->live(),
                TextInput::make('name')
                    ->label(trans('cruds.company.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('default_discount')
                    ->label(trans('cruds.company.fields.default_discount'))
                    ->nullable()
                    ->numeric()
                    ->inputMode('number')
                    ->suffixIcon('carbon-percentage')
                    ->visible(function (callable $get) {
                        return $get('type') == CompanyTypeEnum::EC;
                    }),
                TextInput::make('split_percentage')
                    ->label(trans('cruds.company.fields.split_percentage'))
                    ->nullable()
                    ->numeric()
                    ->inputMode('number')
                    ->suffixIcon('carbon-percentage')
                    ->visible(function (callable $get) {
                        return $get('type') == CompanyTypeEnum::EC;
                    }),
                TextInput::make('slug')
                    ->label(trans('cruds.company.fields.slug'))
                    ->nullable()
                    ->maxLength(100),
                TextInput::make('ga_property_id')
                    ->label(trans('cruds.company.fields.ga_property_id'))
                    ->nullable()
                    ->maxLength(20),
                TextInput::make('description')
                    ->label(trans('cruds.company.fields.description'))
                    ->nullable()
                    ->maxLength(255)
                    ->visible(function (callable $get) {
                        return $get('type') == CompanyTypeEnum::WEBSITE;
                    }),
                TextInput::make('telephone')
                    ->label(trans('cruds.company.fields.telephone'))
                    ->nullable()
                    ->maxLength(255)
                    ->visible(function (callable $get) {
                        return $get('type') == CompanyTypeEnum::WEBSITE;
                    }),
                TextInput::make('address')
                    ->label(trans('cruds.company.fields.address'))
                    ->nullable()
                    ->maxLength(255)
                    ->visible(function (callable $get) {
                        return $get('type') == CompanyTypeEnum::WEBSITE;
                    }),
                Toggle::make('active')
                    ->required()
                    ->default(true)
                    ->label(trans('global.active'))
                    ->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $canUpdateCompany = (bool) ($user?->can('Update:Company'));
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')
                    ->searchable()
                    ->label(trans('cruds.company.fields.name')),
                TextColumn::make('slug')
                    ->searchable()
                    ->label(trans('cruds.company.fields.slug')),
                TextColumn::make('type')
                    ->badge()
                    ->label(trans('cruds.company.fields.type')),
                ToggleColumn::make('active')
                    ->label(trans('cruds.company.fields.active'))
                    ->disabled(fn (): bool => ! $canUpdateCompany),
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
            ])
            ->filters([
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
            'index'  => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'edit'   => EditCompany::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Company>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Company> $query */
        $query = parent::getEloquentQuery();

        return $query;
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
