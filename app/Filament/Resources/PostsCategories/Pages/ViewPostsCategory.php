<?php

namespace App\Filament\Resources\PostsCategories\Pages;

use Filament\Actions\EditAction;
use App\Filament\Resources\PostsCategories\PostsCategoryResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPostsCategory extends ViewRecord
{
    protected static string $resource = PostsCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
