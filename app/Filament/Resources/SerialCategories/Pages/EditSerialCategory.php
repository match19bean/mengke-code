<?php

namespace App\Filament\Resources\SerialCategories\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\SerialCategories\SerialCategoryResource;
use Filament\Resources\Pages\EditRecord;

class EditSerialCategory extends EditRecord
{
    protected static string $resource = SerialCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
