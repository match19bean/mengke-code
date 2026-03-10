<?php

namespace App\Filament\Resources\FilamentComments\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\FilamentComments\FilamentCommentResource;
use Filament\Resources\Pages\EditRecord;

class EditFilamentComment extends EditRecord
{
    protected static string $resource = FilamentCommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
