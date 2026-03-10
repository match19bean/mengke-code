<?php

namespace App\Filament\Resources\SerialChapters\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\SerialChapters\SerialChapterResource;
use Filament\Resources\Pages\ListRecords;

class ListSerialChapters extends ListRecords
{
    protected static string $resource = SerialChapterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
