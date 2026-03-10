<?php

namespace App\Filament\Resources\Celebrities\Pages;

use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Resources\Celebrities\CelebritiesResource;
use App\Models\Celebrities;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * @property Celebrities $record
 */
class EditCelebrities extends EditRecord
{
    protected static string $resource = CelebritiesResource::class;
    protected bool $active;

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
     * 改寫預設Form的儲存按鈕
     *
     * @return array|Action[]|ActionGroup[]
     */
    protected function getFormActions(): array
    {
        return [
            // 覆寫這個方法以隱藏預設的按鈕
            Action::make('draft')
                ->label('儲存為草稿')
                ->color('primary')
                ->action(function () {
                    $this->saveCelebrities();
                }),
            Action::make('publish')
                ->label('儲存並發布')
                ->color('primary')
                ->action(function () {
                    $this->saveCelebrities(true);
                }),
        ];
    }

    protected function saveCelebrities(bool $active = false): void
    {
        $this->active = $active;
        $this->save();
    }

    /**
     * 儲存前處理資料
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function mutateFormDataBeforeSave(array $data): array
    {
        $data['active'] = $this->active;

        if (isset($data['img'])) {
            // 移除 img 欄位，避免更新到資料表中
            unset($data['img']);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $celebrity = $this->record; // 取得模型
        $uploadedImage = session()->pull('uploaded_image');

        if ($uploadedImage) {
            $disk = config('filament.default_filesystem_disk'); // 取得設定中的 Disk
            $storage = Storage::disk($disk); // 取得 Storage 實例

            // 確認檔案是否存在
            if (!$storage->exists($uploadedImage)) {
                Log::error("上傳的檔案找不到：" . $uploadedImage);
                return;
            }

            // 先清除舊圖片
            $celebrity->clearMediaCollection('celebrities');

            // 取得檔案的實際存取方式
            if (in_array($disk, ['local', 'public'])) {
                // 本地存儲，使用 path() 取得完整路徑
                $imagePath = $storage->path($uploadedImage);
                $celebrity->addMedia($imagePath)
                    ->preservingOriginal()
                    ->toMediaCollection('celebrities'); // 添加新上傳的文件
            } else {
                // S3 或其他雲端存儲，使用 temporaryUrl() 取得臨時可存取的 URL
                $imagePath = $storage->temporaryUrl($uploadedImage, now()->addMinutes(10));
                // 下載並存入 Media Library
                $celebrity->addMediaFromUrl($imagePath)
                    ->preservingOriginal()
                    ->toMediaCollection('celebrities');
            }

            Log::info("成功儲存圖片到 Media Library：" . $imagePath);
        }
    }

}
