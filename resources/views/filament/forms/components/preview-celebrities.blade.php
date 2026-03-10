<style scoped>

    p {
        margin-top: 0;
        margin-bottom: 1rem;
    }

    .section-title {
        padding-bottom: 40px;
    }

    .section-title h2 {
        font-size: 14px;
        font-weight: 500;
        padding: 0;
        line-height: 1px;
        margin: 0 0 5px 0;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #aaaaaa;
        font-family: "Noto Sans TC", sans-serif;
    }

    .dark .section-title h2 {
        color: #e5e7eb;
    }

    .section-title h2::after {
        content: "";
        width: 120px;
        height: 1px;
        display: inline-block;
        background: #ffde9e;
        margin: 4px 10px;
    }

    .section-title p {
        margin: 0;
        font-size: 36px;
        font-weight: 700;
        text-transform: uppercase;
        font-family: "Noto Sans TC", sans-serif;
        color: #151515;
    }

    .dark .section-title p {
        color: #f3f4f6;
    }
</style>
<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div>
        <x-filament::modal width="max-w-4xl">
            <x-slot name="heading">
                預覽
            </x-slot>
            <x-slot name="trigger">
                <x-filament::button icon="heroicon-o-eye" wire:click="$refresh()">
                    預覽
                </x-filament::button>
            </x-slot>
            <div class="container mx-auto" data-aos="fade-up">
                @php
                    $renderRich = function ($value) {
                        if ($value === null || $value === '') {
                            return null;
                        }

                        try {
                            /** @var \App\Services\Tiptap\TiptapService $service */
                            $service = app(\App\Services\Tiptap\TiptapService::class);

                            return $service->renderPreviewContent(
                                $value,
                                [\App\Filament\Plugins\YoutubeRichContentPlugin::make()],
                            );
                        } catch (\Throwable) {
                            return is_string($value) ? $value : null;
                        }
                    };
                @endphp
                <div class="section-title">
                    <h2 class="text-2xl font-semibold">風雲人物</h2>
                    <p class="">{{ $get('name') ?? '姓名' }}
                        -{{ $get('position') ?? '人物頭銜' }}</p>
                    <p class="">{{ $get('title') ?? '人物介紹標題' }}</p>
                </div>
                <div class="flex gap-4 pb-5">
                    <div class="xl:w-3/8 xs:w-full h-64 md:h-auto shrink-0" style="width: 330px; height: 330px;">
                        @php
                            $disk = config('filament.default_filesystem_disk');
                            $storage = Illuminate\Support\Facades\Storage::disk($disk);
                            $tempDisk = config('livewire.temporary_file_upload.disk', config('filesystems.default'));
                            $tempStorage = Illuminate\Support\Facades\Storage::disk($tempDisk);
                            $path = null;
                            $images = $get('img') ?? [];

                            // 標準化成陣列
                            if (
                                $images instanceof Livewire\Features\SupportFileUploads\TemporaryUploadedFile
                                || $images instanceof App\Models\Media
                                || is_string($images)
                            ) {
                                $images = [$images];
                            } elseif ($images instanceof Traversable) {
                                $images = iterator_to_array($images, false);
                            } elseif (! is_array($images)) {
                                $images = [];
                            }

                            $paths = collect($images)->map(function ($file) use ($storage, $disk) {
                                if ($file instanceof Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
                                    return $file->temporaryUrl();
                                }

                                if ($file instanceof App\Models\Media) {
                                    return $file->getUrl();
                                }

                                if (is_array($file)) {
                                    if (! empty($file['temporaryUrl'])) {
                                        return $file['temporaryUrl'];
                                    }

                                    if (! empty($file['uuid']) && empty($file['id'])) {
                                        try {
                                            return Livewire\Features\SupportFileUploads\TemporaryUploadedFile::createFromLivewire($file['uuid'])?->temporaryUrl();
                                        } catch (\Throwable) {
                                            // ignore
                                        }
                                    }

                                    if (! empty($file['url'])) {
                                        return $file['url'];
                                    }

                                    if (! empty($file['path'])) {
                                        return $storage->url($file['path']);
                                    }

                                    if (! empty($file['id'])) {
                                        return optional(App\Models\Media::find($file['id']))?->getUrl();
                                    }
                                }

                                if (is_string($file)) {
                                    if (Illuminate\Support\Str::isUuid($file)) {
                                        return optional(App\Models\Media::where('uuid', $file)->first())?->getUrl();
                                    }

                                    if (Illuminate\Support\Str::startsWith($file, ['http://', 'https://'])) {
                                        return $file;
                                    }

                                    if ($storage->exists($file)) {
                                        return $storage->url($file);
                                    }

                                    if ($tempStorage->exists($file)) {
                                        try {
                                            return Livewire\Features\SupportFileUploads\TemporaryUploadedFile::createFromLivewire($file)?->temporaryUrl();
                                        } catch (\Throwable) {
                                            return $tempStorage->url($file);
                                        }
                                    }

                                    return null;
                                }

                                return null;
                            })->filter()->values();

                            $path = $paths->first();

                            if (! $path) {
                                $tmpMedia = App\Models\Media::query()
                                    ->where('model_type', App\Models\Celebrities::class)
                                    ->where('model_id', 0)
                                    ->where('collection_name', 'celebrities')
                                    ->where('custom_properties->user_id', auth()->id())
                                    ->latest()
                                    ->first();

                                $path = $tmpMedia?->getUrl();
                            }
                        @endphp
                        @php
                            $src = $path && Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])
                                ? $path
                                : asset($path ?? 'assets/img/celebrities/300_1.jpg');
                        @endphp
                        <img src="{{ $src }}" class="img-fluid" alt=""
                             style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <div class="flex flex-col grow pl-3">
                        <div class="profile text-xl font-medium px-sm-3 px-xs-0 grow"
                             style="max-width: 100%; overflow: hidden;">
                            {!! $renderRich($get('profile')) ?? '這是預設的人物簡歷' !!}
                        </div>
                        <div class="px-sm-5 px-xs-0 flex items-end" style="max-width: 100%; overflow: hidden;">
                            <span class="text-gray-700">發佈時間：{{ $get('start_date') ?? '發布時間' }}</span>
                        </div>
                    </div>
                </div>

                <div class="row max-w-full text-xl font-medium overflow-hidden mb-4">
                    {!! $renderRich($get('biography')) ?? '這是預設的生平介紹' !!}
                </div>
                <div class="row max-w-full text-xl font-medium overflow-hidden">
                    {!! $renderRich($get('content')) ?? '這是預設的故事內容' !!}
                </div>
                <div class="row max-w-full overflow-hidden items-center py-3">
                    @php
                        $tags = $get('tags') ?? [];
                        if (is_string($tags)) {
                            $tags = array_filter(array_map('trim', explode(',', $tags)));
                        }
                        if (! is_array($tags) && ! $tags instanceof \Traversable) {
                            $tags = [];
                        }
                    @endphp
                    @foreach ($tags as $tag)
                        <span class="ring-1 ring-inset ring-primary-200 bg-primary-50 text-primary-600 text-md font-medium rounded mr-2 py-1 px-2 d-inline-flex align-items-center"
                              style="display: inline-flex;align-items: center;">
                            @svg('ri-hashtag', 'w-4 h-4')
                            {{ $tag }}
                        </span>

                    @endforeach
                </div>

            </div>
        </x-filament::modal>
    </div>
</x-dynamic-component>
