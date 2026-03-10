<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Services\Products\ProductCategoryService;
use App\Traits\FilamentRedirect;
use Cache;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCategory extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = CategoryResource::class;

    //增加父類別ID變數
    public int $parentId;

    //透過網址取得父類別ID
    public function mount(): void
    {
        $this->authorizeAccess();

        $this->fillForm();

        $this->previousUrl = url()->previous();

        if (app()->environment() !== 'testing') {
            $urlArray = parse_url($this->previousUrl);

            if (! is_array($urlArray) || ! isset($urlArray['query'])) {
                $this->redirect(CategoryResource::getUrl('index') . '?filters[active][value]=1&&filters[parent_id][value]=1');

                return;
            }

            $filter = [];
            parse_str($urlArray['query'], $filter);

            if (! isset($filter['filters']['parent_id']['value'])) {
                $this->redirect(CategoryResource::getUrl('index') . '?filters[active][value]=1&&filters[parent_id][value]=1');

                return;
            }

            $parentId = $filter['filters']['parent_id']['value'];
            $this->parentId = is_numeric($parentId) ? (int) $parentId : 0;
        } else {
            $this->parentId = random_int(2, 15);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $record = new ($this->getModel())($data);

        ProductCategoryService::resetCategoryProductCache();

        $record->save();

        return $record;
    }

    protected function afterCreate(): void
    {
        Cache::forget('topCategories');
    }
}
