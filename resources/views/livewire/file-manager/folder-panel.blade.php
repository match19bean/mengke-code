<div x-cloak x-data="{ show: false }"
     x-on:load-folder.window="show = true"
     x-on:reset-folder.window="show = false"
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

        @if($folder)
            <div class="flex flex-row justify-start items-center px-4 border-b">
                <x-dynamic-component :component="'file-manager.icons.folder'"
                                     class="w-16 h-16 mb-2.5" />
                <div class="pb-2 pl-3">
                    <strong class="text-black dark:text-gray-300 ">{{ $folder->name ?? $folder->title }}</strong>
                </div>

            </div>

{{--            <ul class="flex flex-row mt-12 border-t pt-4 dark:border-gray-600">--}}
{{--                <li>--}}
{{--                    <strong class="text-black dark:text-gray-300">{{ $folder->name ?? $folder->title }}</strong>--}}
{{--                </li>--}}
{{--            </ul>--}}

            <div class="mt-2">
                <div class="flex flex-row justify-between items-center">
                    <strong class="text-black dark:text-gray-300">目錄資訊</strong>
                </div>
                <dl class="mt-2 divide-y divide-gray-200 border-b border-t border-gray-200 dark:divide-gray-600 dark:border-white">
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.company') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-300">{{ $folder->company?->name ?? '無法提供' }}</dd>
                    </div>
                    <div class="flex justify-between py-3 px-4 text-sm font-medium">
                        <dt class="text-gray-500 dark:text-gray-200">{{ __('file-manager.created_by') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-300">{{ $folder->owner?->name ?? '無法提供' }}</dd>
                    </div>
                </dl>
            </div>


            <div class="pb-4 pt-4 relative">
                <div class="flex gap-x-4 text-sm">
                    <button @click="Livewire.dispatch('reset-folder', { folder_id: null })" type="button"
                            class="relative rounded-md border text-gray-500 border-gray-300 p-1 hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:border-gray-600 dark:text-white dark:hover:bg-gray-500"
                            @click="open = false">
                        <span class="">關閉</span>
                    </button>

                    @if($folder->isUploadable() && auth()->user()->can('Update', $folder))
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
                                    <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-5 border-b border-gray-200 dark:border-gray-700 pb-3">編輯目錄</h2>

                                    <!-- 目錄標題 -->
                                    <div class="mb-5">
                                        <label for="folderTitle" class="block text-sm font-medium text-gray-700 dark:text-white mb-2">目錄名稱</label>
                                        <input type="text" id="folderTitle" wire:model.live="detail.name"
                                               class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:placeholder-gray-400 p-2 transition-colors">
                                    </div>

                                    @can('Update:Company', $folder)
                                        <!-- 公司選擇 -->
                                        <div class="mb-5">
                                            <label for="companySelect" class="block text-sm font-medium text-gray-700 dark:text-white mb-2">公司</label>
                                            <select id="companySelect" wire:model.live="detail.company_id"
                                                    wire:change="$dispatch('updatedDetailCompanyId', $event.target.value)"
                                                    class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 p-2 transition-colors">
                                                <option value="">選擇公司</option>
                                                @foreach($companies as $id => $name)
                                                    <option value="{{ $id }}">{{ $name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endcan

                                    <!-- 使用者選擇 -->
                                    <div class="mb-5">
                                        <label for="userSelect" class="block text-sm font-medium text-gray-700 dark:text-white mb-2">負責人</label>
                                        <select id="userSelect" wire:model.live="detail.user_id"
                                                class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 p-2 transition-colors">
                                            <option value="">選擇使用者</option>
                                            @foreach($users as $id => $name)
                                                <option value="{{ $id }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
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
                                                wire:click="saveFolder"
                                                wire:target="saveFolder"
                                                wire:loading.attr="disabled"
                                                wire:loading.class="cursor-not-allowed opacity-50">

                                            <!-- Loading 圖示 -->
                                            <svg wire:loading wire:target="saveFolder" class="animate-spin h-5 w-5 mr-2 inline-block text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                            </svg>
                                            儲存
                                        </button>

                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                    @can('Delete', $folder)
                        <button @click="Livewire.dispatch('reset-all')"
                                class="rounded-md border border-danger-300 bg-white text-danger-500 p-1 hover:bg-danger-50 focus:outline-none focus:ring-2 focus:ring-danger-500 dark:border-danger-500 dark:bg-gray-700 dark:text-danger-500 dark:hover:bg-danger-500 dark:hover:text-white"
                                type="button"
                                wire:click="deleteItems">
                            <span class="font-medium">刪除</span>
                        </button>
                    @endcan
                </div>
            </div>
        @endif
    </div>
</div>
