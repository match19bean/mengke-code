<?php

namespace App\Filament\Resources\NewsEmployees\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\NewsEmployees\NewsEmployeeResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditNewsEmployee extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = NewsEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
