<?php

namespace App\Filament\Resources\Folders\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\Folders\FolderResource;
use Filament\Resources\Pages\ListRecords;

class ListFolders extends ListRecords
{
    protected static string $resource = FolderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
