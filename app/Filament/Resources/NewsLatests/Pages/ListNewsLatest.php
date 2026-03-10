<?php

namespace App\Filament\Resources\NewsLatests\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\NewsLatests\NewsLatestResource;
use Filament\Resources\Pages\ListRecords;

class ListNewsLatest extends ListRecords
{
    protected static string $resource = NewsLatestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
