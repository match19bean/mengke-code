<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateCompany extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = CompanyResource::class;
}
