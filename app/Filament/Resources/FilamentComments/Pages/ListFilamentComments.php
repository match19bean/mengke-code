<?php

namespace App\Filament\Resources\FilamentComments\Pages;

use App\Filament\Resources\FilamentComments\FilamentCommentResource;
use Filament\Resources\Pages\ListRecords;

class ListFilamentComments extends ListRecords
{
    protected static string $resource = FilamentCommentResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
