<?php

namespace App\Filament\Resources\Events\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\Events\EventResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Cache;

class EditEvent extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        Cache::forget('latestProducts');
        Cache::tags(['campaign', 'product'])->flush();
    }
}
