<?php

namespace App\Filament\Resources\SerialUnits\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\SerialUnits\SerialUnitsResource;
use Filament\Resources\Pages\ListRecords;

class ListSerialUnits extends ListRecords
{
    protected static string $resource = SerialUnitsResource::class;

    public function getTitle(): string
    {
        return '連載單元列表';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
