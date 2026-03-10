<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Enums\PostStatusEnum;
use App\Enums\PostTypeEnum;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Traits\CreateWithSpatieMediaUpload;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\CreateRecord;

/**
 * @property Post $record
 */
class CreatePost extends CreateRecord
{
    use CreateWithSpatieMediaUpload;

    protected static string $resource = PostResource::class;
    protected bool $active = false;

    //    /**
    //     * 改接儲存動作，判斷是否啟用
    //     *
    //     * @throws \Throwable
    //     */
    //    public function savePost(bool $active = false): true
    //    {
    //        $this->active = $active;
    //        return true;
    //    }

    /**
     * 儲存前處理資料
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        //不走上面自訂的 savePost 方法要強制false走後續審核流程
        $data['type'] = PostTypeEnum::NORMAL;
        $data['active'] = PostStatusEnum::DRAFT;

        if (! isset($data['company_id'])) {
            $user = auth()->user();
            $data['company_id'] = $user?->company_id;
        }

        if (isset($data['cover'])) {
            // 移除 cover 欄位，避免更新到資料表中
            unset($data['cover']);
        }

        return $data;
    }

    /**
     * 隱藏預設Form的儲存按鈕
     *
     * @return array|Action[]|ActionGroup[]
     */
    protected function getFormActions(): array
    {
        return [
            // 覆寫這個方法以隱藏預設的按鈕
        ];
    }
}
