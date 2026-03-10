<div>
    @if(!$currentFolder)
        @include('components.file-manager.partials.empty-application')
    @else
        <div class="w-full" x-data="FileManagerComponent()"
             x-on:livewire-upload-start="uploading = true"
             x-on:livewire-upload-finish="uploading = false"
             x-on:livewire-upload-error="uploading = false"
             x-on:livewire-upload-progress="progress = $event.detail.progress">
            <div class="w-full shadow-sm bg-white border-t border-r border-l border-gray-300 rounded-lg dark:border-gray-700 dark:bg-gray-900">
                <nav class="select-none border-b text-sm mb-4 px-4 sm:px-4 py-1.5 flex items-center border-gray-300 dark:border-gray-700 text-black dark:text-gray-300">
                    @if ((isset($this->currentFolder->parent) && $this->currentFolder?->parent?->canAccess()) || $this->currentFolder->type === \App\Enums\FolderTypeEnum::PUBLIC)
                        <button class="mr-2"
                                @click="Livewire.dispatch('reset-media', { media_id: null })"
                                wire:click="navigateToParent">
                            <x-ri-arrow-left-line class="w-5 h-5" />
                        </button>
                    @else
                        <x-ri-home-office-line class="w-5 h-5 mr-2 cursor-not-allowed" />
                    @endif
                    @foreach ($breadcrumb as $index => $folder)
                        <span class="cursor-pointer flex gap-x-1 items-center"
                              @click="Livewire.dispatch('reset-media', { media_id: null })"
                              wire:click.prevent="navigateToBreadcrumb({{ $index }})">
                            <x-file-manager.icons.folder class="w-5 h-5" /> <span>{{ $folder->name }}</span>
                        </span>

                        @if (!$loop->last)
                            <div class="px-2">
                                <x-file-manager.icons.chevron />
                            </div>
                        @endif
                    @endforeach
                </nav>
                <div class="flex items-center justify-between px-4 pb-4 sm:px-5">
                    <h2 class="flex items-center text-lg font-medium text-gray-900 dark:text-gray-300">
                        {{ $currentFolder->name }}
                        <span class="px-2 text-gray-600 dark:text-gray-400">|</span>
                        <span class="text-gray-500 text-sm dark:text-gray-400">{{ $currentFolder->elements() }}{!! ((count($selectedFolders) + count($selectedFiles)) > 0 ? ' <span class="text-gray-700 dark:text-gray-400">( ' . trans_choice('file-manager.selected', (count($selectedFolders) + count($selectedFiles)), ['value' => (count($selectedFolders) + count($selectedFiles))]) . ' )</span>' : '') !!}</span>
                    </h2>
                    <div class="flex items-center justify-end">
                        <div x-data="{ showUpload: @json(($currentFolder && $currentFolder->isUploadable() || auth()->user()->is_super_admin)) }"
                             x-init="
                            Livewire.hook('message.processed', () => {
                                showUpload = @json(($currentFolder && $currentFolder->isUploadable() || auth()->user()->is_super_admin));
                            });
                         "
                             class="flex items-center justify-end"
                             :class="showUpload ? 'opacity-100' : 'opacity-0 transition-opacity duration-300 pointer-events-none'"
                        >
                            @if((count($selectedFolders) + count($selectedFiles)) > 1 )
                                <button @click="Livewire.dispatch('reset-all')"
                                        class="relative flex flex-nowrap items-center group gap-1 p-1 rounded text-gray-500 border-2 border-white dark:border-gray-900 hover:border-gray-500 dark:hover:border-gray-500"
                                        type="button">

                                    <x-ri-close-circle-fill class="w-6 h-6"/>

                                    <!-- Tooltip -->
                                    <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 -translate-y-2 mt-2 px-3 py-1 bg-gray-100 text-gray-500 text-xs font-bold rounded shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">
                                        取消選取的項目
                                    </div>
                                </button>

                                <div class="px-2 dark:text-gray-500">|</div>
                            @endif

                            @if((count($selectedFolders) + count($selectedFiles)) > 0 &&
                                (count($selectedFolders) === 0 || auth()->user()->is_super_admin))
                                <button @click="Livewire.dispatch('reset-all')"
                                        class="relative flex flex-nowrap items-center group gap-1 p-1 rounded text-danger-500 border-2 border-white dark:border-gray-900 hover:border-danger-500 dark:hover:border-danger-500"
                                        type="button"
                                        wire:click="deleteItems">

                                    <x-ri-delete-bin-fill class="w-6 h-6"/>

                                    <!-- Tooltip -->
                                    <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 -translate-y-2 mt-2 px-3 py-1 bg-danger-100 text-danger-500 text-xs font-bold rounded shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">
                                        刪除選取的項目
                                    </div>
                                </button>

                                <div class="px-2 dark:text-gray-500">|</div>
                            @endif

                            <button class="relative mr-2 p-1 group rounded text-primary-500 border-2 border-white dark:border-gray-900 hover:border-primary-500 dark:hover:border-primary-500"
                                    @click="Livewire.dispatch('reset-all')"
                                    type="button"
                                    wire:click="createNewFolder">
                                <x-ri-folder-add-fill class="w-6 h-6" />
                                <!-- Tooltip -->
                                <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 -translate-y-2 mt-2 px-3 py-1 bg-primary-100 text-primary-500 text-xs font-bold rounded shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">
                                    新增資料夾
                                </div>
                            </button>
                        </div>

                        <input wire:model.live="search"
                               @click="Livewire.dispatch('reset-media', { media_id: null })"
                               class="rounded border border-gray-300 py-2 px-3 text-gray-500 leading-tight focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:me-2 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-500"
                               type="search" placeholder="{{ __('file-manager.search') }}...">
                    </div>

{{--                    <div>--}}
{{--                        <input type="file" wire:model.live="files" name="files" id="fileInput" accept="video/mp4"--}}
{{--                               style="display: none;">--}}

{{--                        <button class="border rounded p-1.5 px-2 md:px-4 flex text-sm items-center gap-x-4 bg-gray-100 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300"--}}
{{--                                @click="Livewire.dispatch('reset-media', { media_id: null })"--}}
{{--                                onclick="document.getElementById('fileInput').click();">--}}
{{--                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"--}}
{{--                                 stroke="currentColor" class="w-6 h-6">--}}
{{--                                <path stroke-linecap="round" stroke-linejoin="round"--}}
{{--                                      d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />--}}
{{--                            </svg>--}}

{{--                            <span class="hidden md:flex">{{ __('file-manager.add_a_file') }}</span>--}}
{{--                        </button>--}}
{{--                    </div>--}}
                </div>
                <div id="filemanager-area"
                     @mousedown="initiateDrawing($event)" @mousemove="draw($event)" @mouseup="stopDrawing()"
                     @mouseleave="stopDrawing()"
                     class="border-t min-h-[400px] border-gray-300 shadow-inner overflow-x-hidden relative dark:border-gray-700"
                     x-bind:class="dropingFile ? 'bg-blue-50 dark:bg-gray-900 border-dashed' : ''">
                    @if($search)
                        <div class="px-4 sm:px-5 py-1 bg-gray-100 border-b border-gray-300 text-sm dark:bg-gray-900 dark:text-gray-300 dark:border-gray-700">{{ (count($searchedFiles) + count($folders)) }} {{ trans_choice('file-manager.search_results', count($searchedFiles) + count($folders)) }}</div>
                    @endif
                    <input type="hidden" id="currentFolder" value="{{$currentFolder->id}}">

                    <template x-if="drawnArea">
                        <div class="drawn-area absolute z-10 border border-blue-300 bg-blue-100/60 dark:bg-blue-100/10 dark:border-gray-500/70"
                             :style="{
                            left: drawnArea.left + 'px',
                            top: drawnArea.top + 'px',
                            width: drawnArea.width + 'px',
                            height: drawnArea.height + 'px'
                        }"></div>
                    </template>

                    <div id="folder-container"
{{--                            x-on:drop="dropingFile = false"--}}
{{--                            x-on:drop.prevent="handleFileDrop($event)"--}}
{{--                            x-on:dragover.prevent="dropingFile = true"--}}
{{--                            x-on:dragleave.prevent="dropingFile = false"--}}
{{--                            x-on:dblclick.self="$wire.createNewFolder()"--}}
                            class="p-2 pb-10 min-h-[500px] select-none overflow-y-auto flex relative flex-wrap content-start">
                        @if ($isCreatingNewFolder)
                        <div class="relative cursor-pointer mb-4 max-w-[137px] min-w-[137px] max-h-[137px] min-h-[137px] items-start p-2 mx-1 text-center"
                             @click.outside="$wire.saveNewFolder">

                            <!-- 取消按鈕 (小 x) -->
                            <button type="button"
                                    class="absolute top-1 left-1 text-gray-700 px-1 rounded-full dark:text-white"
                                    wire:click="cancelNewFolder">
                                &times;
                            </button>

                            <x-file-manager.icons.folder class="mx-auto w-16 h-16 mb-2" />

                            <input type="text" id="new-folder-name" wire:model="newFolderName"
                                   wire:keydown.enter="saveNewFolder"
                                   class="focus:border-none focus:ring-2 focus:ring-primary-500 text-center w-full rounded py-0.5 px-1 text-sm dark:bg-gray-800 dark:text-gray-200">

                            @error('newFolderName')
                            <span class="text-xs leading-none text-danger-500 overflow-hidden text-ellipsis line-clamp-4 mt-2">
                                {{ $message }}
                            </span>
                            @enderror
                        </div>
                    @endif



                        @foreach($folders->sortBy('name') as $folder)
                                <x-file-manager.elements.directory :folder="$folder"
                                                                   :selectedFolders="$selectedFolders"
                                                                   :key="'folder-' . $folder->id" />
                            @endforeach

                        @if($searchedFiles)
                            @foreach($searchedFiles->sortBy('file_name') as $media)
                                <x-file-manager.elements.media :media="$media" :selectedFiles="$selectedFiles"
                                                               :key="'searched-file-' . $media->id" />
                            @endforeach
                        @else
                            @foreach($currentFolder->videos->sortBy('id') as $media)
                                <x-file-manager.elements.media :media="$media" :selectedFiles="$selectedFiles"
                                                               :key="'file-' . $media->id" />
                            @endforeach
                            {{--                            @foreach($currentFolder->getMedia('medialibrary')->sortBy('file_name') as $media)--}}
                            {{--                                <x-file-manager.elements.media :media="$media" :selectedFiles="$selectedFiles"--}}
                            {{--                                                               :key="'file-' . $media->id" />--}}
                            {{--                            @endforeach--}}
                        @endif

                        @if(!$searchedFiles && $folders->isEmpty() && $currentFolder->videos?->isEmpty())
                            <div class="w-full h-full flex justify-center items-center pt-10 text-gray-500 font-bold line-clamp-2">
                                請新增資料夾或上傳影片
                            </div>
                        @endif
                    </div>
                    <livewire:file-manager.folder-manager-panel-component />
                    <livewire:file-manager.file-manager-panel-component />
                    <livewire:file-manager.delete-items-component />
                </div>
                <div x-data="{ showUpload: @json($currentFolder && $currentFolder->isUploadable()) }"
                     x-init="
                            Livewire.hook('message.processed', () => {
                                showUpload = @json($currentFolder && $currentFolder->isUploadable());
                            });
                         "
                     :class="showUpload ? 'opacity-100' : 'opacity-0 transition-opacity duration-300 pointer-events-none'"
                >
                    <div wire:ignore>
                        <x-vimeo-upload :currentFolder="$currentFolder" />
                    </div>
                </div>
            </div>
            {{--新上傳進度提示--}}
            <aside class="fixed z-50 hidden right-5 bottom-5 sm:block" x-cloak x-show="uploading">
                <div id="toast-interactive"
                     class="w-full max-w-xs p-4 text-gray-500 bg-white rounded-lg shadow-sm dark:bg-gray-800 dark:text-gray-400"
                     role="alert">
                    <div class="flex">
                        <div class="inline-flex items-center justify-center shrink-0 w-8 h-8 text-blue-500 bg-blue-100 rounded-lg dark:text-blue-300 dark:bg-blue-900">
                            <svg class="w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                 viewBox="0 0 18 20">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M16 1v5h-5M2 19v-5h5m10-4a8 8 0 0 1-14.947 3.97M1 10a8 8 0 0 1 14.947-3.97" />
                            </svg>
                            <span class="sr-only">Refresh icon</span>
                        </div>
                        <div class="ms-3 text-sm font-normal">
                            <span class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">檔案上傳中</span>
                            <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700">
                                <div class="bg-blue-600 h-2.5 rounded-full"
                                     :style="`width: ${progress}%`  "
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    @endif

    <script>
        function FileManagerComponent() {
            return {
                uploading: false,
                progress: 0,
                dropingFile: false,
                isDrawing: false,
                isPending: false,
                startX: 0,
                startY: 0,
                drawnArea: null,
                drawingTimeout: null,

                initiateDrawing(event) {
                    this.isPending = true;
                    const container = event.currentTarget;
                    const rect = container.getBoundingClientRect();

                    this.startX = event.clientX - rect.left;
                    this.startY = event.clientY - rect.top;

                    this.drawingTimeout = setTimeout(() => {
                        if (this.isPending) {
                            this.startDrawing();
                        }
                    }, 150); // Delay in milliseconds
                },

                startDrawing(event) {
                    this.isDrawing = true;
                    this.isPending = false;
                    this.drawnArea = {
                        left: this.startX,
                        top: this.startY,
                        width: 0,
                        height: 0,
                    };
                },

                draw(event) {
                    if (!this.isDrawing) return;

                    const container = event.currentTarget;
                    const rect = container.getBoundingClientRect();

                    const currentX = event.clientX - rect.left;
                    const currentY = event.clientY - rect.top;

                    const width = currentX - this.startX;
                    const height = currentY - this.startY;

                    this.drawnArea.width = Math.abs(width);
                    this.drawnArea.height = Math.abs(height);

                    if (width < 0) {
                        this.drawnArea.left = currentX;
                    }

                    if (height < 0) {
                        this.drawnArea.top = currentY;
                    }
                },

                stopDrawing() {
                    if (this.isPending) {
                        clearTimeout(this.drawingTimeout);
                        this.isPending = false;
                    }

                    if (this.isDrawing) {
                        this.selectElementsWithinDrawnArea();

                        this.isDrawing = false;
                        this.drawnArea = null;
                    }
                },

                selectElementsWithinDrawnArea() {
                    const container = document.getElementById('folder-container');
                    const drawnRect = {
                        left: this.drawnArea.left,
                        top: this.drawnArea.top,
                        right: this.drawnArea.left + this.drawnArea.width,
                        bottom: this.drawnArea.top + this.drawnArea.height,
                    };

                    container.querySelectorAll('.folder, .file').forEach(element => {
                        const rect = element.getBoundingClientRect();
                        const elementRect = {
                            left: rect.left - container.getBoundingClientRect().left,
                            top: rect.top - container.getBoundingClientRect().top,
                            right: rect.right - container.getBoundingClientRect().left,
                            bottom: rect.bottom - container.getBoundingClientRect().top,
                        };

                        if (this.isElementWithinDrawnArea(drawnRect, elementRect)) {
                            const id = element.getAttribute('data-id');
                            const type = element.classList.contains('folder') ? 'folder' : 'file';

                            if (type == 'folder') {
                                this.$wire.toggleFolderSelection(id);
                            } else {
                                this.$wire.toggleFileSelection(id);
                            }
                        }
                    });
                },

                isElementWithinDrawnArea(drawnRect, elementRect) {
                    return !(drawnRect.left > elementRect.right ||
                        drawnRect.right < elementRect.left ||
                        drawnRect.top > elementRect.bottom ||
                        drawnRect.bottom < elementRect.top);
                },

                handleFileDrop(e) {
                    if (event.dataTransfer.files.length > 0) {
                        const files = e.dataTransfer.files;
                        @this.
                        uploadMultiple('files', files,
                            (uploadedFilename) => {
                            }, () => {
                            }, (event) => {
                            },
                        );
                    }
                },
            };
        }

        function cleanupExpiredTus({
                                     prefix = 'tus::',
                                     maxAgeHours = 48,
                                     debug = true,
                                   } = {}) {
          const now = Date.now();
          const maxAgeMs = maxAgeHours * 60 * 60 * 1000;

          const report = {
            checked: 0,
            removed: 0,
            kept: 0,
            parseFailed: 0,
            missingCreationTime: 0,
            removedItems: [],
            keptItems: [],
          };

          try {
            // 倒著跑，避免 removeItem 造成索引位移漏掃
            for (let i = localStorage.length - 1; i >= 0; i--) {
              const key = localStorage.key(i);
              if (!key || !key.startsWith(prefix)) continue;

              report.checked++;

              const raw = localStorage.getItem(key);
              if (!raw) {
                report.parseFailed++;
                continue;
              }

              let data;
              try {
                data = JSON.parse(raw);
              } catch (e) {
                report.parseFailed++;
                continue;
              }

              const ct = data?.creationTime;
              if (!ct) {
                report.missingCreationTime++;
                report.kept++;
                continue;
              }

              const createdAt = Date.parse(ct);
              if (Number.isNaN(createdAt)) {
                report.parseFailed++;
                report.kept++;
                continue;
              }

              const ageMs = now - createdAt;
              const ageHours = Math.round(ageMs / 1000 / 60 / 60);

              if (ageMs > maxAgeMs) {
                localStorage.removeItem(key);
                report.removed++;
                report.removedItems.push({
                  key,
                  ageHours,
                  filename: data?.metadata?.filename,
                  size: data?.size,
                });
              } else {
                report.kept++;
                report.keptItems.push({
                  key,
                  ageHours,
                  filename: data?.metadata?.filename,
                  size: data?.size,
                });
              }
            }

            if (debug) {
              console.group(`[TUS cleanup] maxAgeHours=${maxAgeHours}`);
              console.log('checked:', report.checked);
              console.log('removed:', report.removed);
              console.log('kept:', report.kept);
              console.log('parseFailed:', report.parseFailed);
              console.log('missingCreationTime:', report.missingCreationTime);

              if (report.removedItems.length) {
                console.log('--- removed items ---');
                console.table(report.removedItems);
              }
              if (report.keptItems.length) {
                console.log('--- kept items ---');
                console.table(report.keptItems);
              }
              console.groupEnd();
            }

            return report;
          } catch (e) {
            console.error('[TUS cleanup failed]', e);
            return null;
          }
        }


        document.addEventListener('livewire:initialized', () => {

            cleanupExpiredTus({ maxAgeHours: 48 });

            Livewire.on('new-folder-created', function() {
                const checkExist = setInterval(function() {
                    let input = document.getElementById('new-folder-name');
                    input.focus();
                    input.select();

                    clearInterval(checkExist);
                }, 100);
            });

            Livewire.on('copy-link', function(event) {
                const link = decodeURIComponent(event.link);

                const showNotification = (message, bgColor, duration) => {
                    const notification = document.getElementById('copyNotification');
                    if (notification) {
                        notification.textContent = message;
                        // notification.className = `top-0 text-white text-sm rounded px-3 p-2 mt-2 ${bgColor}`;
                        notification.classList.remove('hidden');
                        setTimeout(() => {
                            notification.classList.add('hidden');
                        }, duration);
                    }
                };

                if (window.isSecureContext) {
                    navigator.clipboard.writeText(link)
                        .then(() => {
                            showNotification(
                                "{{ __('file-manager.actions.url_copy_pasted') }}",
                                'bg-green-500',
                                2000,
                            );
                        })
                        .catch(() => {
                            showNotification(
                                "{{ __('file-manager.actions.url_not_copy_pasted') }}",
                                'bg-red-500',
                                4000,
                            );
                        });
                } else {
                    showNotification(
                        "{{ __('file-manager.actions.url_not_copy_pasted') }}",
                        'bg-red-500',
                        4000,
                    );
                }
            });
        });
    </script>
</div>
