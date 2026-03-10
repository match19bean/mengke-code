<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Enums\PostStatusEnum;
use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPost extends ViewRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();
        $canUpdatePost = (bool) ($user?->can('Update:Post'));

        return [
            EditAction::make()
                ->visible(fn ($record) => $canUpdatePost && $record->active !== PostStatusEnum::PUBLISHED),
        ];
    }
}
