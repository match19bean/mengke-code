<?php

namespace App\Filament\Resources\ProductDetails\Pages;

use App\Filament\Resources\ProductDetails\ProductDetailResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateProductDetail extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = ProductDetailResource::class;
}
