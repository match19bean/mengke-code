<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Throwable;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Enums\CourseChapterTypeEnum;
use App\Enums\CourseTypeEnum;
use App\Models\Course;
use App\Models\CourseChapter;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Http;
use stdClass;

class ChapterRelationManager extends RelationManager
{
    protected static string $relationship = 'chapters';

    protected static function getModelLabel(): ?string
    {
        return trans('cruds.course.chapters.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('cruds.course.fields.chapter_name'))
                    ->maxLength(255)
                    ->required()
                    ->columnSpanFull()
                    ->live(),
                Hidden::make('unit_count')->default(0),
                Hidden::make('sort')
                    ->default(
                        function ($get) {
                            /** @var Course $owner */
                            $owner = $this->ownerRecord;

                            return CourseChapter::where('course_id', $owner->id)
                                ->where('type', CourseChapterTypeEnum::CHAPTER)
                                ->max('sort') + 1;
                        }
                    ),

                // 嵌套 Repeater 用來處理章節中的單元
                Repeater::make('units')
                    ->label(__('cruds.course.fields.unit'))
                    ->relationship()
                    ->schema([
                        Hidden::make('type')->default(CourseChapterTypeEnum::UNIT),
                        TextInput::make('title')
                            ->label(__('cruds.course.fields.unit_name'))
                            ->maxLength(255)
                            ->required()
                            ->live(),
                        // ->required(fn (Get $get, $state): ?bool => $get('../../chapter_name') != null),
                        //                        TextInput::make('price')
                        //                            ->label(__('cruds.serial.fields.price'))
                        //                            ->hint(__('cruds.serial.fields.price_hint'))
                        //                            ->hintColor('primary')
                        //                            ->required()
                        //                            ->numeric()
                        //                            ->afterStateHydrated(function ($state, callable $set) {
                        //                                if (is_null($state)) {
                        //                                    $set('price', 1); // 若 price 為 null，就預設為 1
                        //                                }
                        //                            }),
                        Toggle::make('isFree')
                            ->label('免費章節')
                            ->default(function (callable $get, RelationManager $livewire) {
                                /** @var Course $course */
                                $course = $livewire->getOwnerRecord();

                                return $course->list_price === 0;
                            })
                            ->disabled(function (callable $get, RelationManager $livewire) {
                                /** @var Course $course */
                                $course = $livewire->getOwnerRecord();

                                return $course->list_price === 0;
                            })
                            ->dehydrated()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                //                                if ($state) {
                                //                                    $set('price', 0); // 勾起來 → 免費
                                //                                } else {
                                //                                    $set('price', 1); // 沒勾 → 可填價格
                                //                                }
                            }),
                        TextInput::make('duration')
                            ->label(__('cruds.course.fields.duration'))
                            ->hint(__('cruds.course.fields.duration_hint'))
                            ->disabled()
                            ->dehydrated(),
                        Hidden::make('convert_url')->dehydrated(false),
                        TextInput::make('url')
                            ->label(trans('cruds.course.fields.url'))
                            ->hint(__('cruds.course.fields.url_hint'))
                            ->maxLength(100)
                            ->live()
                            ->suffixActions([
                                Action::make('點擊測試')
                                    ->icon('ri-external-link-line')
                                    ->color(fn ($get) => $get('convert_url') ? 'primary' : 'secondary') // 動態變色
                                    ->url(fn ($get) => $get('convert_url'))
                                    ->openUrlInNewTab()
                                    ->tooltip(function ($state, callable $get) {

                                        if ($get('convert_url')) {
                                            return '點擊測試';
                                        } else {
                                            return '請輸入影片網址';
                                        }
                                    })
                                    ->disabled(fn ($get) => ! $get('convert_url')),
                            ])->afterStateUpdated(function ($state, callable $set) {
                                if (! $state) {
                                    return;
                                }

                                // 提取 Vimeo Video ID
                                $videoId = Course::extractVideoId($state);

                                if (! $videoId) {
                                    $set('duration', null); // 無效的 URL 清空 duration
                                    $set('convert_url', null); // 無效的 URL 清空 convert_url

                                    return;
                                }

                                // 調用方法獲取影片詳情
                                $videoDetails = Course::getVideoDetails($videoId);

                                if ($videoDetails) {
                                    $set('duration', $videoDetails['duration']); // 設置時長
                                    $set('convert_url', $videoDetails['player_embed_url']); // 設置嵌入播放 URL
                                } else {
                                    $set('duration', null);
                                    $set('convert_url', null);
                                }

                            })->afterStateHydrated(function ($state, callable $set) {
                                if (! $state) {
                                    return;
                                }

                                // 當 URL 已存在（編輯模式），初始化 convert_url
                                $convertedUrl = Course::convertUrl($state, [
                                    'autoplay' => false,
                                    'loop'     => false,
                                ]);

                                $set('convert_url', $convertedUrl);
                            }),
                    ])
                    ->columnSpanFull()
                    ->reorderableWithDragAndDrop() // 啟用排序功能，並指定排序欄位
                    ->orderColumn('sort')
                    ->collapsed() // 讓單元的 Repeater 可以展開/收起
                    ->addActionLabel(__('cruds.course.add_unit'))
                    ->itemLabel(function (array $state): string {
                        $title = $state['title'] ?? '未命名單元';
                        $isFree = $state['isFree'] ?? false;

                        return $isFree
                            ? "{$title}（免費）"
                            : "{$title}";
                    }),

                //                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var Builder<CourseChapter> $query */
                $query = $this->getRelationship()->getQuery();

                return $query->with('units')->oldest();
            })
            ->heading(__('cruds.course.tabs.chapters'))
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('index')
                    ->label(trans('cruds.course.fields.chapter_index'))
                    ->alignment(Alignment::Center)
                    ->state(
                        static function (HasTable $livewire, stdClass $rowLoop): string {
                            return (string) (
                                $rowLoop->iteration +
                                ((int) $livewire->getTableRecordsPerPage() * ((int) $livewire->getTablePage() - 1))
                            );
                        }
                    ),

                TextColumn::make('title')
                    ->label(trans('cruds.course.fields.chapter_name'))
                    ->alignment(Alignment::Center),
                TextColumn::make('units_count')
                    ->label(trans('cruds.course.fields.unit_count'))
                    ->alignment(Alignment::Center)
                    ->getStateUsing(fn ($record) => $record->units()->count()),
                // 可列出章節內單元價格加總
                //                TextColumn::make('units_total_price')
                //                    ->label(trans('cruds.course.fields.chapter_price'))
                //                    ->alignment(Alignment::Center)
                //                    ->getStateUsing(function ($record) {
                //                        // 預加載後可避免每次都查 DB
                //                        return $record->units->sum('price') ?? 0;
                //                    })
                //                    ->formatStateUsing(fn ($state) => '$' . number_format($state)),

                TextColumn::make('chapter_duration')
                    ->alignment(Alignment::Center)
                    ->label(trans('cruds.course.fields.duration')),
            ])->reorderable('sort') // 讓使用者可以拖曳排序
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('tts_automation')
                    ->label('文字轉語音自動化')
                    ->icon('heroicon-o-speaker-wave')
                    ->modalHeading('送出文字轉語音任務')
                    ->visible(
                        function ($record) {
                            if (config('app.env') !== 'local') {
                                return false;
                            }

                            $owner = $this->getOwnerRecord();

                            if (! $owner instanceof Course) {
                                return false;
                            }

                            return $owner->type === CourseTypeEnum::AUDIO_BOOK;
                        }
                    )
                    ->schema([
                        TextInput::make('drive_url')
                            ->label('Google Drive 資料夾連結')
                            ->required(),

                        TextInput::make('epub_id')
                            ->label('書籍編號')
                            ->required(),

                        Select::make('gender')
                            ->label('語音性別')
                            ->options([
                                '男聲' => '男聲',
                                '女聲' => '女聲',
                            ])
                            ->default('女聲')
                            ->required(),

                        Select::make('engine')
                            ->label('語音模型')
                            ->options([
                                'Azure-tts'            => '微軟Azure TTS',
                                'MiniMax-speech-02-hd' => 'Minimax',
                            ])
                            ->default('Azure-tts')
                            ->required(),

                        Select::make('output_format')
                            ->label('輸出格式')
                            ->options([
                                'MP3' => 'MP3',
                                'MP4' => 'MP4',
                            ])
                            ->default('MP4')
                            ->required(),

                        FileUpload::make('cover_image')
                            ->label('封面圖片 (僅 MP4)')
                            ->image()
                            ->directory('tmp')  // 儲存到 storage/app/tmp
                            ->visibility('private')
                            ->preserveFilenames()
                            ->maxFiles(1), // 確保只有單檔

                        TextInput::make('drive_parent_folder_id')
                            ->label('Drive 上層資料夾 ID')
                            ->default(''),
                    ])
                    ->action(function (array $data) {
                        $course = $this->getOwnerRecord();

                        if (! $course instanceof Course) {
                            Notification::make()
                                ->title('錯誤')
                                ->body('無法取得課程資料')
                                ->danger()
                                ->send();

                            return;
                        }

                        try {
                            // 從網址取出最後一段 (folder_id)
                            $folderId = null;
                            if (! empty($data['drive_url'])) {
                                // 例如：https://drive.google.com/drive/u/1/folders/1733cnREKisAsJFmbnNMpf_SDEeL0vFTo
                                $parts = explode('/', rtrim($data['drive_url'], '/'));
                                $folderId = end($parts); // 取最後一段
                            }

                            // 確保抓到東西
                            if (! $folderId) {
                                Notification::make()
                                    ->title('❌ 錯誤')
                                    ->body('無法解析 Google Drive 連結，請確認格式。')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $request = Http::asMultipart();

                            $request->attach('folder_id', $folderId);
                            $request->attach('epub_id', $data['epub_id']);
                            $request->attach('course_id', $course->ulid);
                            $request->attach('gender', $data['gender']);
                            $request->attach('engine', $data['engine']);
                            $request->attach('output_format', $data['output_format']);
                            $request->attach('drive_parent_folder_id', $data['drive_parent_folder_id'] ?? '');

                            $media = $course->getFirstMedia('cover');
                            if ($media && file_exists($media->getPath())) {
                                $stream = fopen($media->getPath(), 'r');

                                if (is_resource($stream)) {
                                    $request->attach(
                                        'cover_image',
                                        $stream,
                                        $media->file_name
                                    );
                                }
                            }

                            /** @var \Illuminate\Http\Client\Response $response */
                            $response = $request->post(config('project.fastapi_url').'/drive/download-and-convert');

                            if ($response->successful()) {
                                Notification::make()
                                    ->title('任務已送出')
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('API 呼叫失敗')
                                    ->danger()
                                    ->send();
                            }
                        } catch (Throwable $e) {

                            Notification::make()
                                ->title('錯誤')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                CreateAction::make()->label(__('cruds.course.add_chapter')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
