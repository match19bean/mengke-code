<?php

namespace App\Filament\Resources\Serials\Pages;

use App\Enums\SerialStatusEnum;
use App\Filament\Resources\Serials\SerialResource;
use App\Models\Serial;
use App\Traits\CreateWithSpatieMediaUpload;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property Serial $record
 */
class CreateSerial extends CreateRecord
{
    use CreateWithSpatieMediaUpload;
    protected static string $resource = SerialResource::class;
    protected SerialStatusEnum $status;

    protected function afterCreate(): void
    {
        // 將今天建立、暫時未綁定 model 的圖片綁定到當前資料
        Media::query()->where('model_id', '0')
            ->where('model_type', $this->getModel())
            ->whereNotNull('custom_properties->user_id')
            ->whereDate('created_at', '>=', Carbon::today())
            ->update(['model_id' => $this->record->id, 'custom_properties' => []]);

        $this->record->refresh();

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
