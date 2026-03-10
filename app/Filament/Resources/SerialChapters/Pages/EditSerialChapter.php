<?php

namespace App\Filament\Resources\SerialChapters\Pages;

use Filament\Actions\DeleteAction;
use App\Filament\Resources\SerialChapters\SerialChapterResource;
use Filament\Resources\Pages\EditRecord;

class EditSerialChapter extends EditRecord
{
    protected static string $resource = SerialChapterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
