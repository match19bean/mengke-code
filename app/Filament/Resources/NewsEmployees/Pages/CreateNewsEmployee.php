<?php

namespace App\Filament\Resources\NewsEmployees\Pages;

use App\Filament\Resources\NewsEmployees\NewsEmployeeResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateNewsEmployee extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = NewsEmployeeResource::class;
}
