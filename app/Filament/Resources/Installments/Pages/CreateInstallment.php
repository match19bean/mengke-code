<?php

namespace App\Filament\Resources\Installments\Pages;

use App\Filament\Resources\Installments\InstallmentResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateInstallment extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = InstallmentResource::class;
}
