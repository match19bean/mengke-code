<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Resources\ProductContributors\ProductContributorResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductContributorsRelationManager extends RelationManager
{
    //    use CanBeEmbeddedInModals;

    protected static string $relationship = 'productContributors';

    protected static function getModelLabel(): ?string
    {
        return trans('cruds.productContributor.title');
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans('cruds.productContributor.title');
    }

    public function form(Schema $schema): Schema
    {
        return ProductContributorResource::form($schema);
    }

    public function table(Table $table): Table
    {
        return ProductContributorResource::table($table);
    }

    public function isReadOnly(): bool
    {
        return false;
    }
}
