<?php

namespace App\Filament\Resources\Events\Pages;

use Cache;
use App\Filament\Resources\Events\EventResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateEvent extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = EventResource::class;

    protected function afterCreate(): void
    {
        Cache::forget('latestProducts');
    }
}
