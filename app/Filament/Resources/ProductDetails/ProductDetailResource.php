<?php

namespace App\Filament\Resources\ProductDetails;

use App\Filament\Resources\ProductDetails\Pages\CreateProductDetail;
use App\Filament\Resources\ProductDetails\Pages\EditProductDetail;
use App\Filament\Resources\ProductDetails\Pages\ListProductDetails;
use App\Models\ProductDetail;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductDetailResource extends Resource
{
    protected static ?string $model = ProductDetail::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = '商品管理';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return trans('cruds.productDetail.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.productDetail.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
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
            'index'  => ListProductDetails::route('/'),
            'create' => CreateProductDetail::route('/create'),
            'edit'   => EditProductDetail::route('/{record}/edit'),
        ];
    }
}
