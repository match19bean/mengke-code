<?php

namespace App\Filament\Resources\Celebrities\Pages;

use App\Filament\Resources\Celebrities\CelebritiesResource;
use App\Models\Celebrities;
use App\Traits\CreateWithSpatieMediaUpload;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * @property Celebrities $record
 */
class CreateCelebrities extends CreateRecord
{
    use CreateWithSpatieMediaUpload;

    protected static string $resource = CelebritiesResource::class;

    protected bool $active;

    protected function getActions(): array
    {
        return [
            Action::make('fillFakeData')
                ->label('填充假資料')
                ->action(function () {
                    $this->form->fill([
                        'name'       => '宋芳儀',
                        'position'   => '流行音樂巨星',
                        'title'      => '傳奇女神：燦爛星光下的芳名',
                        'sort'       => 1,
                        'profile'    => '宋芳儀，是一位在流行音樂界嶄露頭角的台灣女歌手，擁有獨特的嗓音和深情的演唱風格。她的歌曲深受廣大樂迷喜愛，不僅展現了她的音樂才華，更凸顯了她在舞台上的磁性魅力。宋芳儀專注於創作具有情感共鳴的歌曲，引領著樂迷進入她獨特的音樂世界。',
                        'biography'  => '<p>宋芳儀出生於台灣一個音樂世家，從小就展現了音樂天賦。她熱愛唱歌，常常在家人面前展示她的歌唱才華，獲得了家人和朋友們的讚賞。</p><p>在成長過程中，宋芳儀堅定地決心成為一名音樂家，她努力學習音樂理論和表演技巧，並參加各種歌唱比賽，逐漸建立起自己的音樂風格。</p><p>進入成人後，宋芳儀開始了她的音樂生涯，通過不懈的努力和對音樂的熱愛，她逐漸獲得了廣大樂迷的認可，成為了一名備受矚目的流行音樂巨星。</p>',
                        'content'    => '<p>在一次重要的演唱會上，宋芳儀突然失聲，無法順利完成表演。這對於一位以聲音為生的歌手來說，是一次巨大的挑戰。但是，宋芳儀沒有放棄，她堅定地相信自己的實力和毅力，堅持進行表演。</p><p>在觀眾的鼓勵和支持下，宋芳儀以全新的表演方式完成了整場演出，用心靈深處的情感感動了在場的每一個人。這場演唱會成為了她事業中的一個轉折點，也讓人們見證了她真正的堅強和魅力。</p><p>從此以後，宋芳儀更加珍惜自己的聲音和音樂事業，她不斷挑戰自己，追求更高的音樂境界，成為了一位備受尊重的音樂偶像，影響著無數年輕人追求夢想和堅持信念。</p>',
                        'start_date' => Carbon::now()->format('Y-m-d'),
                        'end_date'   => Carbon::now()->addDays(7)->format('Y-m-d'),
                        'active'     => true,
                    ]);

                    // 調試表單的狀態
                    // dd($this->form->getState());
                })
                ->color('primary'),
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
        $this->create();
    }

    /**
     * 儲存前處理資料
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['active'] = $this->active;

        if (isset($data['img'])) {
            // 移除 img 欄位，避免更新到資料表中
            unset($data['img']);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $celebrity = $this->record; // 取得模型
        $uploadedImage = session()->pull('uploaded_image');

        if ($uploadedImage) {
            $disk = config('filament.default_filesystem_disk'); // 取得設定中的 Disk
            $storage = Storage::disk($disk); // 取得 Storage 實例

            // 確認檔案是否存在
            if (! $storage->exists($uploadedImage)) {
                Log::error('上傳的檔案找不到：'.$uploadedImage);

                return;
            }

            // 取得檔案的實際存取方式
            if (in_array($disk, ['local', 'public'])) {
                // 本地存儲，使用 path() 取得完整路徑
                $imagePath = $storage->path($uploadedImage);
            } else {
                // S3 或其他雲端存儲，使用 temporaryUrl() 取得臨時可存取的 URL
                $imagePath = $storage->temporaryUrl($uploadedImage, now()->addMinutes(10));
            }

            // 先清除舊圖片
            $celebrity->clearMediaCollection('celebrities');

            // 下載並存入 Media Library
            $celebrity->addMediaFromUrl($imagePath)
                ->preservingOriginal()
                ->toMediaCollection('celebrities');

            Log::info('成功儲存圖片到 Media Library：'.$imagePath);
        }
    }

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         Action::make('preview')
    //             ->label('Preview')
    //             ->view('components.platform.celebrities.preview', ['formData' => $this->form->getState()])
    //             ->icon('heroicon-o-eye'),
    //     ];
    // }
}
