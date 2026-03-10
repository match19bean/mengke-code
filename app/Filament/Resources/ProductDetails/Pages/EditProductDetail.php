<?php

namespace App\Filament\Resources\ProductDetails\Pages;

use Filament\Actions\DeleteAction;
use App\Filament\Resources\ProductDetails\ProductDetailResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditProductDetail extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = ProductDetailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
