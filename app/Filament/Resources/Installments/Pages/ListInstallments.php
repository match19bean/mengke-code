<?php

namespace App\Filament\Resources\Installments\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\Installments\InstallmentResource;
use Filament\Resources\Pages\ListRecords;

class ListInstallments extends ListRecords
{
    protected static string $resource = InstallmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
