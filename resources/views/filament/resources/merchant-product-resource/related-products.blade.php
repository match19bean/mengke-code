<div>
    @if (!$isEmbedded)
        <div class="flex items-start gap-3 rounded-lg bg-warning-50 p-4 text-warning-700 dark:bg-warning-950 dark:text-warning-300">
            <svg class="mt-0.5 h-5 w-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376a12.02 12.02 0 1 0 17.874 0M12 15.75h.008v.008H12v-.008z" />
            </svg>
            <p class="text-sm">此商品尚未完成 embedding，請先更新 embedding 後再查看相關商品。</p>
        </div>

    @elseif (empty($products))
        <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">沒有找到相關商品。</p>

    @else
        {{-- 相似度判讀指南 --}}
        <div class="mb-4 rounded-lg bg-gray-50 p-3 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
            <div class="flex items-start gap-2 mb-2">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-500 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                </svg>
                <div class="flex-1">
                    <h4 class="text-xs font-semibold text-gray-900 dark:text-gray-100 mb-1.5">相似度判讀指南</h4>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-2 w-2 rounded-full bg-emerald-500 dark:bg-emerald-400 ring-1 ring-emerald-500/30 dark:ring-emerald-400/30"></span>
                            <span class="text-gray-700 dark:text-gray-300">80-100% 非常相似</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-2 w-2 rounded-full bg-blue-500 dark:bg-blue-400 ring-1 ring-blue-500/30 dark:ring-blue-400/30"></span>
                            <span class="text-gray-700 dark:text-gray-300">70-79% 相當相似</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-2 w-2 rounded-full bg-amber-500 dark:bg-amber-400 ring-1 ring-amber-500/30 dark:ring-amber-400/30"></span>
                            <span class="text-gray-700 dark:text-gray-300">60-69% 有關聯</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-2 w-2 rounded-full bg-orange-500 dark:bg-orange-400 ring-1 ring-orange-500/30 dark:ring-orange-400/30"></span>
                            <span class="text-gray-700 dark:text-gray-300">50-59% 弱關聯</span>
                        </div>
                        <div class="flex items-center gap-1.5 col-span-2">
                            <span class="inline-flex h-2 w-2 rounded-full bg-gray-400 dark:bg-gray-500 ring-1 ring-gray-400/30 dark:ring-gray-500/30"></span>
                            <span class="text-gray-700 dark:text-gray-300">&lt;50% 相關性低</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach ($products as $product)
                @php
                    $payload = $product['payload'] ?? [];
                    $score = round(($product['score'] ?? 0) * 100);

                    // 根據分數決定顏色
                    $scoreColor = match(true) {
                        $score >= 80 => 'text-emerald-600 dark:text-emerald-400',
                        $score >= 70 => 'text-blue-600 dark:text-blue-400',
                        $score >= 60 => 'text-amber-600 dark:text-amber-400',
                        $score >= 50 => 'text-orange-600 dark:text-orange-400',
                        default => 'text-gray-500 dark:text-gray-400',
                    };
                @endphp

                <div class="flex items-start gap-3 py-3">
                    {{-- 縮圖 --}}
                    @if ($payload['image_url'] ?? null)
                        <img
                            src="{{ $payload['image_url'] }}"
                            alt="{{ $payload['title'] ?? '' }}"
                            class="h-14 w-14 shrink-0 rounded-md object-cover"
                            loading="lazy"
                            onerror="this.classList.add('hidden')"
                        >
                    @else
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-md bg-gray-100 dark:bg-gray-800">
                            <svg class="h-6 w-6 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21z" />
                            </svg>
                        </div>
                    @endif

                    {{-- 商品訊息 --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $payload['title'] ?? '—' }}
                            </p>

                            @if ($payload['category'] ?? null)
                                <span class="inline-flex items-center rounded-md bg-primary-100 px-2 py-0.5 text-xs font-medium text-primary-700 dark:bg-primary-950 dark:text-primary-400">
                                    {{ $payload['category'] }}
                                </span>
                            @endif
                        </div>

                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ $payload['external_id'] ?? '' }}
                            @if ($payload['price'] ?? null)
                                · {{ number_format((int) $payload['price']) }} 元
                            @endif
                        </p>
                    </div>

                    {{-- 相似度 + 連接 --}}
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs font-medium {{ $scoreColor }}">
                            相似 {{ $score }}%
                        </span>

                        @if ($payload['url'] ?? null)
                            <a
                                href="{{ $payload['url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300"
                            >
                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5M13.5 6H21M13.5 6l-7.5 7.5M21 6l-7.5 7.5" />
                                </svg>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
