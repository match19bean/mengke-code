<?php

namespace App\Filament\Resources\PostsCategories\Pages;

use App\Filament\Resources\PostsCategories\PostsCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePostsCategory extends CreateRecord
{
    protected static string $resource = PostsCategoryResource::class;

    /**
     * 儲存前處理資料
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {

        if (!isset($data['parent'])) {
            $data['parent'] = 0;
        }

        return $data;
    }
}
