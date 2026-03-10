<?php

namespace App\Filament\Resources\News\Pages;

use App\Enums\ActiveEnum;
use App\Filament\Resources\News\NewsResource;
use App\Models\NewsCategory;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListNews extends ListRecords
{
    protected static string $resource = NewsResource::class;
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $categories = NewsCategory::with('company')->where('active', 1)->get(['id', 'name', 'company_id']);
        $user = auth()->user();
        if ($user && ! $user->is_platform_staff) {
            $categories = $categories->where('company_id', $user->company_id);
        }
        $models = static::getResource()::getEloquentQuery();

        $tabs = [];

        foreach ($categories as $category) {
            $companyName = $category->company?->name;
            $tabLabel = $companyName ? "{$companyName} - {$category->name}" : $category->name;

            $tabs[$category->id] = Tab::make($tabLabel)
                ->badge($models->clone()->where('news_category_id', $category->id)->where('active', ActiveEnum::TRUE)->count())
                ->modifyQueryUsing(function ($query) use ($category) {
                    return $query->where('news_category_id', $category->id);
                });
        }

        return $tabs;
    }
}
