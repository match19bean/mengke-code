<?php

namespace App\Filament\Resources\NewsLatests\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\NewsLatests\NewsLatestResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditNewsLatest extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = NewsLatestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
