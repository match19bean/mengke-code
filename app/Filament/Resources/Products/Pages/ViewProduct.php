<?php

namespace App\Filament\Resources\Products\Pages;

use Filament\Schemas\Schema;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\RelationManagers\ProductContributorsRelationManager;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\EditAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextEntry::make('id')
                    ->label(trans('cruds.product.fields.id')),
                TextEntry::make('title')
                    ->label(trans('cruds.product.fields.title'))
            ]);
    }

    public function getRelationManagers(): array
    {
        return [
            ProductContributorsRelationManager::class,
        ];
    }

    public function getTitle(): string | Htmlable
    {
        return '新增 ' . trans('cruds.product.title') . trans('cruds.productContributor.title');
    }
}
