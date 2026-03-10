<?php

namespace App\Filament\Resources\Authors\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\Authors\AuthorResource;
use Filament\Resources\Pages\ListRecords;

class ListAuthors extends ListRecords
{
    protected static string $resource = AuthorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
