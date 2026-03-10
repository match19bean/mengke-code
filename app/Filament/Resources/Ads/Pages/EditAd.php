<?php

namespace App\Filament\Resources\Ads\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Cache;
use App\Filament\Resources\Ads\AdResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditAd extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = AdResource::class;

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
        Cache::forget('ads');
    }
}
