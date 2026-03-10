<?php

namespace App\Filament\Resources\ProductContributors;

use App\Enums\ProductContributorTypeEnum;
use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Resources\ProductContributors\Pages\CreateProductContributor;
use App\Filament\Resources\ProductContributors\Pages\EditProductContributor;
use App\Filament\Resources\ProductContributors\Pages\ListProductContributors;
use App\Filament\Resources\Products\RelationManagers\ProductContributorsRelationManager;
use App\Models\ProductContributor;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use Livewire\Component;

class ProductContributorResource extends Resource
{
    protected static ?string $model = ProductContributor::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = '商品管理';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return trans('cruds.productContributor.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.productContributor.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $companyId = $user?->company_id;

        return $schema
            ->components([
                Select::make('company_id')
                    ->label(trans('cruds.company.title'))
                    ->required()
                    ->relationship(name: 'company', titleAttribute: 'name')
                    ->hidden(! $isSuperAdmin)
                    ->default(function (Component $livewire) use ($companyId) {
                        $ownerCompanyId = null;

                        if ($livewire instanceof ProductContributorsRelationManager) {
                            $ownerCompanyId = optional($livewire->getOwnerRecord())->company_id;
                        } elseif (property_exists($livewire, 'record') && $livewire->record instanceof ProductContributor) {
                            $ownerCompanyId = $livewire->record->company_id;
                        }

                        return $ownerCompanyId ?? $companyId;
                    })
                    ->preload(),
                Select::make('type')
                    ->label(trans('cruds.productContributor.fields.type'))
                    ->required()
                    ->default(1)
                    ->options(ProductContributorTypeEnum::class),
                Select::make('product_id')
                    ->relationship('product', 'title')
                    ->label(trans('cruds.productContributor.fields.product_id'))
                    ->default(function (Component $livewire) {
                        if ($livewire instanceof ProductContributorsRelationManager) {
                            return optional($livewire->getOwnerRecord())->getKey();
                        }

                        if (property_exists($livewire, 'record') && $livewire->record instanceof ProductContributor) {
                            return $livewire->record->product_id;
                        }

                        $productId = request()->query('product_id');

                        return $productId !== null ? (int) $productId : null;
                    })
                    ->required()
                    ->hiddenOn(ProductContributorsRelationManager::class),
                TextInput::make('name')
                    ->label(trans('cruds.productContributor.fields.name'))
                    ->required()
                    ->unique(ignoreRecord: true, modifyRuleUsing: function (Unique $rule, Get $get, ?string $state, ?Model $record, Component $livewire) {
                        $ownerProductId = null;

                        if ($livewire instanceof ProductContributorsRelationManager) {
                            $ownerProductId = optional($livewire->getOwnerRecord())->getKey();
                        } elseif ($record?->getAttribute('product_id')) {
                            $ownerProductId = $record->getAttribute('product_id');
                        } else {
                            $ownerProductId = request()->query('product_id');
                        }

                        $type = $get('type');
                        if ($type instanceof ProductContributorTypeEnum) {
                            $type = $type->value;
                        }

                        return $rule->where('type', $type)
                            ->where('name', $state)
                            ->where('product_id', $ownerProductId);
                    })
                    ->maxLength(255),
                SimpleRichEditor::make('intro')
                    ->label(trans('cruds.productContributor.fields.intro'))
                    ->json()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('product.title')
                    ->label(trans('cruds.productContributor.fields.product_id'))
                    ->sortable()
                    ->hiddenOn(ProductContributorsRelationManager::class),
                TextColumn::make('type')
                    ->label(trans('cruds.productContributor.fields.type'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(trans('cruds.productContributor.fields.name'))
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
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
            'index'  => ListProductContributors::route('/'),
            'create' => CreateProductContributor::route('/create'),
            'edit'   => EditProductContributor::route('/{record}/edit'),
        ];
    }
}
