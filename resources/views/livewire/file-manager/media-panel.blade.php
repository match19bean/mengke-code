<div x-cloak x-data="{ show: false }"
     x-init="
        Livewire.hook('message.processed', () => {
            show = false; // 預設關閉，避免錯誤
        });
     "
     x-on:load-file.window="show = true"
     x-on:reset-file.window="show = false"
     x-on:reset-all.window="show = false"
     :class="{ 'block animate-[slideIn_0.5s_forwards]': show, 'hidden animate-[slideOut_0.5s_forwards]': !show }"
     class="absolute w-screen max-w-md top-0 end-0 bottom-0">

    <div class="bg-white border-l min-h-full shadow-lg border-gray-300 p-4 relative dark:bg-gray-700 dark:border-white">
        <div class="ms-3 absolute end-4 top-4 flex h-7 items-center">
            <button @click="Livewire.dispatch('reset-all')" type="button"
                    class="relative rounded-md border text-gray-500 border-gray-300 p-1 hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:border-gray-600 dark:text-white dark:hover:bg-gray-500"
                    @click="open = false">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                     aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        @if($media)
            <div class="flex flex-row justify-start items-center border-b pb-2 ">
                @if($media && $media->status == 1)
                    <img src="{{ $media->thumbnail_url }}"
                         class="shadow dark:bg-gray-700 max-w-20 max-h-20 mx-2" alt="folder">

                @elseif($media)
                    <x-dynamic-component :component="'file-manager.icons.mimes.video'"
                                         class="w-16 h-16 mb-2.5" />
                @else
                    <x-dynamic-component :component="'file-manager.icons.mimes.' . getFileType($media->mime_type)"
                                         class="w-16 h-16 mb-2.5" />
                @endif
                <div class="flex flex-wrap text-left items-center pr-5">
                    <strong class="overflow-hidden wrap-break-word w-full block dark:text-gray-300">{{ $media->name ?? $media->title }}</strong>
                </div>
            </div>

{{--            <ul class="flex flex-row mt-12 border-t pt-4 dark:border-gray-600">--}}
{{--                <li>--}}
{{--                    <strong class="text-black dark:text-gray-300">{{ $media->name ?? $media->title }}</strong>--}}
{{--                </li>--}}
{{--            </ul>--}}

            <div class="mt-2">
                <div class="flex flex-row justify-between items-center">
                    <strong class="text-black dark:text-gray-300">影片資訊</strong>
                    <div class="flex items-center">
                        <a wire:click.prevent="$dispatch('copy-link', { link: '{{ $media->link }}' })"
                           class="group rounded inline-flex items-center font-bold text-primary-500 cursor-pointer">
                            <x-heroicon-c-link class="w-5 h-5"/>
                        </a>
                        <a class="inline-flex items-center font-bold text-primary-500">
                            <span class="ms-2">{{ $media->link }}</span>
                        </a>
                    </div>

                </div>
                <div id="copyNotification" class="hidden top-0 text-white text-sm rounded px-3 py-1.5 my-3 bg-red-500"></div>
                <dl class="mt-2 divide-y divide-gray-200 border-b border-t border-gray-200 dark:divide-gray-600 dark:border-white">
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.duration') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-300">{{ $media->human_readable_duration }}</dd>
                    </div>
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.mediaSize') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-300">{{ $media->human_readable_size }}</dd>
                    </div>
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.mediaType') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-300">{{ $media->mime_type ?? '無法提供'}}</dd>
                    </div>
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.created') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-300">{{ $media->created_at->diffForHumans() }}</dd>
                    </div>
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.modified') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-300">{{ $media->updated_at->diffForHumans() }}</dd>
                    </div>
                    @if(auth()->user()->is_super_admin)
                        <div class="flex justify-between py-3 px-4 text-sm font-medium">
                            <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.company') }}</dt>
                            <dd class="text-gray-900 dark:text-gray-300">{{ $media->company?->name ?? '無法提供' }}</dd>
                        </div>
                        <div class="flex justify-between py-3 px-4 text-sm font-medium">
                            <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.created_by') }}</dt>
                            <dd class="text-gray-900 dark:text-gray-300">{{ $media->createdUser?->name ?? '無法提供' }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="mt-2">
                <div class="flex flex-row justify-between items-center">
                    <strong class="text-black dark:text-gray-300">影片摘要</strong>
                </div>
                <dl class="mt-2 divide-y divide-gray-200 border-b border-t border-gray-200 dark:divide-gray-600 dark:border-white">
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ $media->description ?? '-' }}</dt>
                    </div>
                </dl>
            </div>

            <div class="pb-4 pt-4 relative">
                <div class="flex gap-x-4 text-sm">
                    @if($media instanceof \App\Models\Media)
                        <a href="{{ $media->getUrl() }}" download
                           class="group border rounded p-1.5 inline-flex items-center font-medium text-blue-500 group-hover:text-blue-900 dark:text-blue-300 dark:group-hover:text-blue-400">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                 stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                        </a>
                    @endif
                    <button @click="Livewire.dispatch('reset-media', { media_id: null })" type="button"
                            class="relative rounded-md border text-gray-500 border-gray-300 p-1 hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:border-gray-600 dark:text-white dark:hover:bg-gray-500"
                            @click="open = false">
                        <span class="">關閉</span>
                    </button>

                    <!-- 確保 Alpine.js 正常運作 -->
                    <div x-data="{ openModal: false }">
                        <!-- 編輯按鈕 -->
                        <button @click="openModal = true"
                                type="button"
                                class="relative rounded-md border border-primary-300 bg-white text-primary-500 p-1 hover:bg-primary-50 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:border-primary-500 dark:bg-gray-700 dark:text-primary-500 dark:hover:bg-primary-500 dark:hover:text-white">
                            <span class="font-medium">編輯</span>
                        </button>

                        <!-- Modal 遮罩 -->
                        <div x-show="openModal"
                             x-transition:enter="ease-out duration-300"
                             x-transition:enter-start="opacity-0 scale-90"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="ease-in duration-200"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-90"
                             class="fixed inset-0 bg-gray-300/50 flex justify-center items-center z-50"
                             @click.away="openModal = false"
                             x-on:close-modal.window="openModal = false">

                            <!-- Modal 內容 -->
                            <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-xl max-w-md w-full mx-4 transform transition-all"
                                 @click.stop>
                                <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-5 border-b border-gray-200 dark:border-gray-700 pb-3">編輯影片</h2>

                                <!-- 影片標題 -->
                                <div class="mb-5">
                                    <label for="videoTitle" class="block text-sm font-medium text-gray-700 dark:text-white mb-2">標題</label>
                                    <input type="text" id="videoTitle" wire:model.live="video.title"
                                           class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:placeholder-gray-400 p-2 transition-colors">
                                </div>

                                <!-- 影片描述 -->
                                <div class="mb-5">
                                    <label for="videoDescription" class="block text-sm font-medium text-gray-700 dark:text-white mb-2">描述</label>
                                    <textarea id="videoDescription" wire:model.live="video.description" rows="5"
                                              class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:placeholder-gray-400 p-2 h-24 resize-y transition-colors"></textarea>
                                </div>

                                <!-- 按鈕區 -->
                                <div class="flex justify-end gap-x-3 mt-6">
                                    <button type="button"
                                            class="px-4 mr-3 py-2 bg-gray-200 dark:bg-gray-600 rounded-md text-gray-700 font-bold dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-400 transition-colors"
                                            @click="openModal = false">
                                        取消
                                    </button>
                                    <button type="button"
                                            class="px-4 py-2 bg-primary-500 text-white rounded-md hover:bg-primary-600 font-bold focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
                                            wire:click="saveVideo"
                                            wire:target="saveVideo"
                                            wire:loading.attr="disabled"
                                            wire:loading.class="cursor-not-allowed opacity-50">

                                        <!-- Loading 圖示 -->
                                        <svg wire:loading wire:target="saveVideo" class="animate-spin h-5 w-5 mr-2 inline-block text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                        儲存
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @if($media)
                        <button @click="Livewire.dispatch('reset-all')"
                                class="rounded-md border border-danger-300 bg-white text-danger-500 p-1 hover:bg-danger-50 focus:outline-none focus:ring-2 focus:ring-danger-500 dark:border-danger-500 dark:bg-gray-700 dark:text-danger-500 dark:hover:bg-danger-500 dark:hover:text-white"
                                type="button"
                                wire:click="deleteMedia">
                            <span class="font-medium">刪除</span>
                        </button>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
