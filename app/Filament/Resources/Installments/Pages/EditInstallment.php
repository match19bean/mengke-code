<?php

namespace App\Filament\Resources\Installments\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\Installments\InstallmentResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditInstallment extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = InstallmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
