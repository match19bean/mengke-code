<?php

namespace App\Filament\Resources\ProductContributors\Pages;

use App\Filament\Resources\ProductContributors\ProductContributorResource;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Models\ProductContributor;
use App\Traits\CreateWithSpatieMediaUpload;
use Filament\Resources\Pages\CreateRecord;

/**
 * @property ProductContributor $record
 */
class CreateProductContributor extends CreateRecord
{
    use CreateWithSpatieMediaUpload;

    protected static string $resource = ProductContributorResource::class;

    protected function getRedirectUrl(): string
    {
        return ViewProduct::getUrl(['record' => $this->record->product_id]);
    }
}
