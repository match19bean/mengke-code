<?php

namespace App\Filament\Resources\AudioBooks\Pages;

use Filament\Schemas\Components\Tabs\Tab;
use Filament\Actions\CreateAction;
use App\Enums\CourseStatusEnum;
use App\Filament\Resources\AudioBooks\AudioBookResource;
use Filament\Resources\Pages\ListRecords;

class ListAudioBooks extends ListRecords
{
    protected static string $resource = AudioBookResource::class;

    public function getTabs(): array
    {
        $statuses = CourseStatusEnum::cases(); // 獲取所有的枚舉案例
        $courses = static::getResource()::getEloquentQuery();
        $tabs = [
            '所有' => Tab::make(trans('global.all'))
                ->badge($courses->count()) // 顯示所有貼文數量
                ->badgeColor('primary') // 給 "所有" 頁籤設定顏色
        ];

        foreach ($statuses as $status) {
            $tabs[$status->getLabel()] = Tab::make($status->getLabel())
                ->badge($courses->clone()->where('status', $status->value)->count()) // 計算對應狀態的貼文數量
                ->badgeColor($status->color())
                ->modifyQueryUsing(function () use ($status) {
                    $query = static::getResource()::getEloquentQuery();
                    return $query->where('status', $status->value); // 過濾對應狀態的貼文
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
