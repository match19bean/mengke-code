<?php

namespace App\Filament\Resources\Ads\Pages;

use Cache;
use App\Filament\Resources\Ads\AdResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateAd extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = AdResource::class;

    protected function afterCreate(): void
    {
        Cache::forget('ads');
    }
}
