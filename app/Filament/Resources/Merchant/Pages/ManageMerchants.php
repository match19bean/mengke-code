<?php

namespace App\Filament\Resources\Merchant\Pages;

use App\Filament\Resources\Merchant\MerchantResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMerchants extends ManageRecords
{
    protected static string $resource = MerchantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
