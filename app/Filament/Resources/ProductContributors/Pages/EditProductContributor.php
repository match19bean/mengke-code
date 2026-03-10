<?php

namespace App\Filament\Resources\ProductContributors\Pages;

use App\Filament\Resources\ProductContributors\ProductContributorResource;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Models\ProductContributor;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProductContributor extends EditRecord
{
    protected static string $resource = ProductContributorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        /** @var ProductContributor $record */
        $record = $this->getRecord();

        return ViewProduct::getUrl(['record' => $record->product_id]);
    }
}
