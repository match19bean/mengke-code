<x-filament-panels::page>
    @vite('resources/js/filament/components/epub-checker.js')

    @php
        $epubCheckConfig ??= [
            'productId' => null,
            'epubUrl' => null,
            'apiBaseUrl' => config('app.url'),
            'endpoints' => [],
        ];
        $epubCheckConfigJson = json_encode($epubCheckConfig);
    @endphp

    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <form wire:submit.prevent="$refresh">
                {{ $this->form }}
            </form>
        </div>

        @if($epubCheckConfig['productId'])
            <div
                id="epub-checker"
                class="w-full"
                data-epub-check-config="{{ $epubCheckConfigJson }}"
                data-livewire-id="{{ $this->getId() }}"
            ></div>
        @else
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                <p class="text-gray-500 dark:text-gray-400 text-center">
                    請選擇一個 EPUB 產品以開始檢查
                </p>
            </div>
        @endif
    </div>
</x-filament-panels::page>
