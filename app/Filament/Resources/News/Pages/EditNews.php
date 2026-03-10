<?php

namespace App\Filament\Resources\News\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\News\NewsResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditNews extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = NewsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
