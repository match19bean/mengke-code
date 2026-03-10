<?php

namespace App\Filament\Resources\NewsEmployees\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\NewsEmployees\NewsEmployeeResource;
use Filament\Resources\Pages\ListRecords;

class ListNewsEmployee extends ListRecords
{
    protected static string $resource = NewsEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
