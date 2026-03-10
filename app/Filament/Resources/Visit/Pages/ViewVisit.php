<?php

namespace App\Filament\Resources\Visit\Pages;

use App\Filament\Resources\Visit\VisitResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewVisit extends ViewRecord
{
    protected static string $resource = VisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
