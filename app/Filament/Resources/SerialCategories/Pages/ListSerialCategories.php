<?php

namespace App\Filament\Resources\SerialCategories\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\SerialCategories\SerialCategoryResource;
use Filament\Resources\Pages\ListRecords;

class ListSerialCategories extends ListRecords
{
    protected static string $resource = SerialCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
