<?php

namespace App\Filament\Resources\Installments;

use App\Filament\Resources\Installments\Pages\CreateInstallment;
use App\Filament\Resources\Installments\Pages\EditInstallment;
use App\Filament\Resources\Installments\Pages\ListInstallments;
use App\Models\Installment;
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

class InstallmentResource extends Resource
{
    protected static ?string $model = Installment::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = '商品管理';
    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Installment');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.installment.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.installment.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isPlatformStaff = (bool) ($user?->is_platform_staff);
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
                    ->live(),
                TextInput::make('name')
                    ->label(trans('cruds.installment.fields.name'))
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
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $isPlatformAdmin = (bool) ($user?->is_platform_admin);
        $canUpdateInstallment = (bool) ($user?->can('Update:Installment'));
        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')
                    ->label(trans('cruds.installment.fields.name'))
                    ->searchable(),
                TextColumn::make('company.name')
                    ->label(trans('cruds.installment.fields.company_id'))
                    ->searchable()
                    ->visible($isSuperAdmin || $isPlatformAdmin),
                ToggleColumn::make('active')
                    ->label(trans('cruds.news.fields.active'))
                    ->disabled(fn (): bool => ! $canUpdateInstallment),
                TextColumn::make('created_at')
                    ->label(trans('global.created_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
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
            'index'  => ListInstallments::route('/'),
            'create' => CreateInstallment::route('/create'),
            'edit'   => EditInstallment::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Installment>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Installment> $builder */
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
