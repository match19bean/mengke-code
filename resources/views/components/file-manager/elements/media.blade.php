@props(['folder', 'media', 'selectedFiles', 'key'])

<div
        :class="{ 'bg-blue-400/50 hover:bg-blue-300/50 dark:bg-gray-700 hover:dark:bg-gray-500 group border border-gray-500': @json($selectedFiles).includes({{ $media->id }}) }"
        x-on:click="$wire.toggleFileSelection({{ $media->id }}); shiftKey = false; $wire.handleMediaClick({{ $media->id }})"
        data-id="{{ $media->id }}"
        id="{{ $key }}"
        class="file cursor-pointer mb-4 max-w-[137px] min-w-[137px] max-h-[137px] min-h-[137px] items-start p-2 mx-1 hover:bg-blue-100 hover:dark:bg-gray-700 text-center select-none">
    <div>
        @if($media && $media->status == 1)
            <img src="{{ $media->thumbnail_url }}"
                 class="mx-auto shadow bg-white mt-3 max-w-20 max-h-20 mb-2" alt="folder">
        @elseif($media)
            <x-dynamic-component id="icon-{{ $key }}" :component="'file-manager.icons.mimes.video'"
                                 class="mx-auto w-20 h-20" />
        @else
            <x-dynamic-component id="icon-{{ $key }}"
                                 :component="'file-manager.icons.mimes.' . getFileType($media->mime_type)"
                                 class="mx-auto w-20 h-20" />
        @endif
    </div>

    <div class="flex flex-wrap text-center">
        <span class="text-ellipsis overflow-hidden wrap-break-word w-full block text-xs max-w-[150px] dark:text-gray-200">{{ Str::limit($media->name ?? $media->title, 38) }}</span>
        @if($media->status == 0)
            <small class="w-full block text-xs text-primary-500 mt-1">影片處理中</small>
        @endif
    </div>
</div>
