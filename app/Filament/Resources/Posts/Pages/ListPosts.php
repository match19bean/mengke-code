<?php

namespace App\Filament\Resources\Posts\Pages;

use Filament\Schemas\Components\Tabs\Tab;
use Filament\Actions\CreateAction;
use App\Enums\PostStatusEnum;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Resources\Pages\ListRecords;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    public function getTabs(): array
    {

        $statuses = PostStatusEnum::cases(); // 獲取所有的枚舉案例
        $posts = static::getResource()::getEloquentQuery(); // 獲取Resource的 Post Query

        $tabs = [
            '所有' => Tab::make(trans('global.all'))
                ->badge($posts->count()) // 顯示所有貼文數量
                ->badgeColor('primary') // 給 "所有" 頁籤設定顏色
        ];

        foreach ($statuses as $status) {
            $tabs[$status->getLabel()] = Tab::make($status->getLabel())
                ->badge($posts->clone()->where('active', $status)->count()) // 計算對應狀態的貼文數量
                ->badgeColor($status->color())
                ->modifyQueryUsing(function () use ($status) {
                    $query = static::getResource()::getEloquentQuery();
                    return $query->where('active', $status->value); // 過濾對應狀態的貼文
                });
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
