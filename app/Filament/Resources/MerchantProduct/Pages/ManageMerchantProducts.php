<?php

namespace App\Filament\Resources\MerchantProduct\Pages;

use App\Filament\Resources\MerchantProduct\MerchantProductResource;
use Filament\Resources\Pages\ManageRecords;

class ManageMerchantProducts extends ManageRecords
{
    protected static string $resource = MerchantProductResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
