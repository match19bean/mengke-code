<?php

namespace App\Filament\Resources\Folders\Pages;

use Filament\Actions\DeleteAction;
use App\Filament\Resources\Folders\FolderResource;
use Filament\Resources\Pages\EditRecord;

class EditFolder extends EditRecord
{
    protected static string $resource = FolderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
