<div class="relative w-full overflow-hidden carousel-components tiptap-block-wrapper" style="white-space: normal !important;">
    <!-- Carousel Wrapper -->
    <div class="flex transition-transform duration-500 ease-in-out carousel-wrappers tiptap-block" data-index="0">
        @foreach($images as $index => $item)
            <div class="flex-none w-full flex items-center justify-center">
                <img src="{{ config('filament.default_filesystem_disk') === 's3-storage' ? config('filesystems.disks.s3-storage.url') . $item['url'] : $item['url'] }}"
                {{--<img src="{{ config('filesystems.disks.s3-storage.url') . $item['url'] }}"--}}
                     class="w-auto h-auto" alt="{{ $item['desc'] }}"
                     style="display: block; max-height: 35vh">
            </div>
        @endforeach
    </div>

    <!-- Text Wrapper -->
    <div class="text-wrapper flex justify-center">
        @foreach($images as $index => $item)
            <div class="text-item text-zinc-800 cursor-pointer p-2 text-center {{ $index == 0 ? 'active' : '' }}"
                 onclick="moveToIndex(this, {{ $index }})"
                 title="{{ $item['desc'] }}">
                 {{ $item['desc'] }}
            </div>
        @endforeach
    </div>

    <!-- Navigation buttons -->
    <button type="button" class="absolute top-1/2 left-0 transform -translate-y-1/2 text-primary-400 w-10 h-10"
            onclick="moveCarousel(this, 'prev')">
        <x-ri-arrow-left-s-line />
    </button>
    <button type="button" class="absolute top-1/2 right-0 transform -translate-y-1/2 text-primary-400 w-10 h-10"
            onclick="moveCarousel(this, 'next')">
        <x-ri-arrow-right-s-line />
    </button>
</div>
