<?php

namespace App\Filament\Resources\Points\Pages;

use App\Filament\Resources\Points\PointResource;
use App\Models\Point;
use Filament\Resources\Pages\EditRecord;

/**
 * @property Point $record
 */
class EditPoint extends EditRecord
{
    protected static string $resource = PointResource::class;

    protected function getRedirectUrl(): string
    {
        $email = $this->record->user?->email;
        $query = $email ? '?search=' . $email : '';

        return $this->getResource()::getUrl('index') . $query;
    }
}
