<?php

namespace App\Filament\Resources\NewsCategories\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\NewsCategories\NewsCategoryResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\EditRecord;

class EditNewsCategory extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = NewsCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
