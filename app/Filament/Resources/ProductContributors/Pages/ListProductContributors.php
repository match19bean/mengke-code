<?php

namespace App\Filament\Resources\ProductContributors\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\ProductContributors\ProductContributorResource;
use Filament\Resources\Pages\ListRecords;

class ListProductContributors extends ListRecords
{
    protected static string $resource = ProductContributorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
