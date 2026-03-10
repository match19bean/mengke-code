<?php

namespace App\Filament\Resources\Celebrities\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\Celebrities\CelebritiesResource;
use Filament\Resources\Pages\ListRecords;

class ListCelebrities extends ListRecords
{
    protected static string $resource = CelebritiesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
