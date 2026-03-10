@props(['folder', 'selectedFolders'])

<div
        :class="{ 'bg-gray-200 hover:bg-blue-300/50 dark:bg-gray-700 hover:dark:bg-gray-500 group border border-gray-500': @json($selectedFolders).includes({{ $folder->id }}) }"
        x-on:click="$wire.toggleFolderSelection({{ $folder->id }}); shiftKey = false; $wire.handleFolderClick({{ $folder->id }})"
        x-on:dblclick="$wire.navigateToFolder({{ $folder->id }}); shiftKey = false"
        data-id="{{ $folder->id }}"
        class="folder cursor-pointer mb-4 max-w-[137px] min-w-[137px] max-h-[137px] min-h-[137px] items-start p-2 mx-1 hover:bg-blue-100 hover:dark:bg-gray-700 text-center select-none">
    <x-file-manager.icons.folder class="mx-auto w-20 h-20" />

    <div class="flex flex-wrap text-center">
        <span class="text-ellipsis overflow-hidden wrap-break-word w-full block text-xs max-w-[150px] dark:text-gray-200 rounded">
            {{ ($folder->type === \App\Enums\FolderTypeEnum::PRIVATE && auth()->user()->is_super_admin) ? $folder->slug : $folder->name }}
        </span>
        <small :class="{ 'text-blue-600': @json($selectedFolders).includes({{ $folder->id }}) }"
               class="w-full block text-xs text-blue-500 mt-1">{{ $folder->elements() }}</small>
    </div>
</div>
