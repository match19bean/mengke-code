<?php

namespace App\Filament\Resources\Companies\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\Companies\CompanyResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
