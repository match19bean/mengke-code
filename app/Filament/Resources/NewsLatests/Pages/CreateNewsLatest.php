<?php

namespace App\Filament\Resources\NewsLatests\Pages;

use App\Filament\Resources\NewsLatests\NewsLatestResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateNewsLatest extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = NewsLatestResource::class;
}
