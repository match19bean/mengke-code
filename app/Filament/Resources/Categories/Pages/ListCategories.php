<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Services\Products\ProductCategoryService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    public int $parentId = 1;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->hidden($this->parentId <= 1),
        ];
    }

    public function mount(): void
    {
        $this->authorizeAccess();

        $this->loadDefaultActiveTab();

        $urlArray = parse_url(url()->previous());
        if (request()->has('filters')) {
            $filters = request()->input('filters');
            $parentValue = $filters['parent_id']['value'] ?? null;
            $this->parentId = is_numeric($parentValue) ? (int) $parentValue : $this->parentId;
        } elseif (is_array($urlArray) && isset($urlArray['query']) && Str::contains($urlArray['query'], '[parent_id][value]')) {
            parse_str($urlArray['query'], $query);
            $parentValue = $query['filters']['parent_id']['value'] ?? null;
            if (is_numeric($parentValue)) {
                $this->parentId = (int) $parentValue;
            }
        }
    }

    public function getBreadcrumbs(): array
    {
        $categoryPath = array_reverse(
            ProductCategoryService::getCategoryPath($this->parentId),
            true
        );
        $breadcrumbs = [CategoryResource::getUrl('index') . '?filters[active][value]=1&filters[parent_id][value]=1' => '全站分類'];
        foreach ($categoryPath as $id => $name) {
            $breadcrumbs[CategoryResource::getUrl('index') . '?filters[active][value]=1&filters[parent_id][value]=' . $id] = $name;
        }
        return $breadcrumbs;
    }
}
