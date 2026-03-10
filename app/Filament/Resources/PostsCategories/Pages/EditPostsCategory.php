<?php

namespace App\Filament\Resources\PostsCategories\Pages;

use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\PostsCategories\PostsCategoryResource;
use Filament\Resources\Pages\EditRecord;

class EditPostsCategory extends EditRecord
{
    protected static string $resource = PostsCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * 儲存前處理資料
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {

        if (!isset($data['parent'])) {
            $data['parent'] = 0;
        }

        return $data;
    }
}
