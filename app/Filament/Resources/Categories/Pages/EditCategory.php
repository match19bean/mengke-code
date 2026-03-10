<?php

namespace App\Filament\Resources\Categories\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Cache;
use App\Filament\Resources\Categories\CategoryResource;
use App\Services\Products\ProductCategoryService;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCategory extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update($data);
        ProductCategoryService::resetCategoryProductCache();
        return $record;
    }

    protected function afterSave(): void
    {
        Cache::forget('topCategories');
    }
}
