<?php

namespace App\Filament\Resources\AudioBooks\Pages;

use Exception;
use Cache;
use App\Enums\CourseStatusEnum;
use App\Enums\ProductTypeEnum;
use App\Filament\Resources\AudioBooks\AudioBookResource;
use App\Models\Course;
use App\Models\Product;
use App\Services\course\CourseService;
use App\Services\Tiptap\TiptapService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property Course $record
 */
class CreateAudioBook extends CreateRecord
{
    protected static string $resource = AudioBookResource::class;

    protected CourseStatusEnum $status;

    protected ?string $isbn = null;

    protected ?string $eisbn = null;

    /** @var array<int|string, mixed>|string|null */
    protected array|string|null $productDetailIntro = null;

    /** @var array<int|string, mixed>|string|null */
    protected array|string|null $productDetailDescription = null;

    /** @var array<int|string, mixed> */
    protected array $videoLinks = [];

    /**
     * 儲存前處理資料
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->captureProductIdentifiers($data);
        $this->captureProductDetailFields($data);
        $this->videoLinks = $data['video_links'] ?? [];

        unset($data['isbn'], $data['eisbn'], $data['intro'], $data['description'], $data['video_links']);

        if (isset($data['cover'])) {
            // 移除 cover 欄位，避免更新到資料表中
            unset($data['cover']);
        }

        if (isset($data['isFree'])) {

            if ($data['isFree']) {
                $data['list_price'] = 0;
            }

            unset($data['isFree']);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $service = new CourseService();
        $service->countUnits($this->record);

        // 將今天建立、暫時未綁定 model 的圖片綁定到當前資料
        Media::query()->where('model_id', '0')
            ->where('model_type', $this->getModel())
            ->whereNotNull('custom_properties->user_id')
            ->whereDate('created_at', '>=', Carbon::today())
            ->update(['model_id' => $this->record->id, 'custom_properties' => []]);

        $this->record->refresh();

        $product = new Product();
        $product->number = (string) $this->record->id;
        $product->type = ProductTypeEnum::AUDIO_BOOK;
        $product->title = $this->record->name.'|'.$this->record->title;
        $product->start_date = $this->record->start_date;
        $product->end_date = $this->record->end_date;
        $product->lang = $this->record->lang;
        $product->list_price = $this->record->list_price;
        $product->isbn = $this->isbn;
        $product->eisbn = $this->eisbn;
        $product->video_links = empty($this->videoLinks) ? null : $this->videoLinks;
        $product->tax = 1;
        $product->active = false;
        $product->save();

        // 同步 tags（這裡要先取出 tag 名稱陣列）
        $tagNames = $this->record->tags->pluck('name')->toArray();
        $product->syncTags($tagNames);

        $product->productDetail()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'description' => $this->productDetailDescription,
                'intro'       => $this->productDetailIntro,
            ],
        );

        // 取得圖片，並複製至 Product
        $media = $this->record->getFirstMedia('course-cover');

        if ($media) {
            try {
                $disk = config('filament.default_filesystem_disk'); // 取得使用的儲存 Disk
                $storage = Storage::disk($disk); // 取得 Storage 實例

                // 相對路徑（給 exists 檢查用）
                $relativePath = $media->getPathRelativeToRoot();

                // 檢查檔案是否存在
                if (! $storage->exists($relativePath)) {
                    Log::error('上傳的檔案找不到：'.$media->file_name);

                    return;
                }

                // 依照儲存 disk 使用對應方法處理
                if (in_array($disk, ['local', 'public'])) {
                    // 本地儲存，使用實體路徑加載
                    $newMedia = $product
                        ->addMedia($media->getPath()) // 使用本地實體路徑
                        ->preservingOriginal()
                        ->usingName($media->name)
                        ->usingFileName($media->file_name)
                        ->toMediaCollection('product');
                } else {
                    // 雲端儲存（如 S3），使用 temporaryUrl() 抓圖
                    $temporaryUrl = $storage->temporaryUrl($relativePath, now()->addMinutes(10));

                    $newMedia = $product
                        ->addMediaFromUrl($temporaryUrl) // 使用 HTTP URL 載入
                        ->preservingOriginal()
                        ->usingName($media->name)
                        ->usingFileName($media->file_name)
                        ->toMediaCollection('product');
                }

                // 設定排序欄位
                $newMedia->order_column = 1;
                $newMedia->save();

            } catch (Exception $e) {
                Log::channel('slack')->critical(
                    'CreateAudioBook:afterCreate:課程圖片Create複製失敗：Course id:'.$this->record->id.', Product id:'.$product->id.', '.$e->getMessage()
                );
            }
        }

        $this->record->units()->update(['isFree' => $this->record->list_price == 0]);
        //新上架有聲書 cache 清除
        Cache::forget('latestAudioBooks');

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

    /**
     * @param array<string, mixed> $data
     */
    private function captureProductIdentifiers(array $data): void
    {
        $this->isbn = $this->normalizeIdentifier($data['isbn'] ?? null);
        $this->eisbn = $this->normalizeIdentifier($data['eisbn'] ?? null);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function captureProductDetailFields(array $data): void
    {
        $intro = $data['intro'] ?? null;
        $description = $data['description'] ?? null;

        $this->productDetailIntro = is_array($intro) || is_string($intro)
            ? TiptapService::sanitizeBackground($intro)
            : null;

        $this->productDetailDescription = is_array($description) || is_string($description)
            ? TiptapService::sanitizeBackground($description)
            : null;
    }

    private function normalizeIdentifier(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
