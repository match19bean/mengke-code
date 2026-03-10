<?php

namespace App\Filament\Resources\PostsCategories\Pages;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Filament\Resources\PostsCategories\PostsCategoryResource;
use Filament\Resources\Pages\ListRecords;

class ListPostsCategories extends ListRecords
{
    protected static string $resource = PostsCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
