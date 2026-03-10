<style scoped>
    .text-wrapper {
        width: 100%;
        display: flex;
    }

    .text-item {
        flex: 1;
        text-align: center;
        padding: 10px;
        cursor: pointer;
        background-color: #e4e4e7;
        transition: border 0.3s ease;
        border: 2px solid transparent;
    }

    .text-item.active {
        border-bottom: 3px solid rgba(251,191,36,1);
    }

    .tiptap-editor .ProseMirror table {
        margin-block-start: 1rem;
        padding: 1rem 0;
        overflow-x: auto;
    }

    .tiptap-editor .ProseMirror pre {
        background: #000000;
        color: #d6deeb;
        padding: .5rem 1rem;
        border-radius: .5rem;
        font-size: .875rem;
        font-family: ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,Liberation Mono,Courier New,monospace,monospace;
    }

    p:empty {
        padding: 10px;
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
        word-wrap: break-word;  /* 讓長單字自動換行 */
        word-break: break-word; /* 避免過長的詞溢出 */
        overflow-wrap: break-word; /* 讓內容超出時能自動換行 */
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
        <x-filament::modal width="w-[344px] md:w-[750px] lg:w-[1000px] ">

            <x-slot name="heading">
                預覽
            </x-slot>
            <x-slot name="trigger">
                <x-filament::button icon="heroicon-o-eye" wire:click="$refresh">
                    預覽
                </x-filament::button>
            </x-slot>
            <div class="container mx-auto preview-modal" data-aos="fade-up">
                <div class="section-title">
                    <h2 class="text-2xl font-semibold">精選文章</h2>
                    <p class="">{{ $get('title') ?? __('cruds.posts.table.title') }}</p>
                </div>
                @php
                    $renderRich = function ($value) {
                        if ($value === null || $value === '') {
                            return null;
                        }

                        /** @var \App\Services\Tiptap\TiptapService $service */
                        $service = app(\App\Services\Tiptap\TiptapService::class);

                        return $service->renderPreviewContent(
                            $value,
                            [\App\Filament\Plugins\YoutubeRichContentPlugin::make()],
                        );
                    };

                    $overview = $get('overview');
                    $content = $get('content');
                @endphp
                @if($overview)
                    <div class="flex justify-center items-center text-2xl text-primary-600 font-bold">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="50" height="50">
                            <path d="M4.58341 17.3211C3.55316 16.2274 3 15 3 13.0103C3 9.51086 5.45651 6.37366 9.03059 4.82318L9.92328 6.20079C6.58804 8.00539 5.93618 10.346 5.67564 11.822C6.21263 11.5443 6.91558 11.4466 7.60471 11.5105C9.40908 11.6778 10.8312 13.159 10.8312 15C10.8312 16.933 9.26416 18.5 7.33116 18.5C6.2581 18.5 5.23196 18.0095 4.58341 17.3211ZM14.5834 17.3211C13.5532 16.2274 13 15 13 13.0103C13 9.51086 15.4565 6.37366 19.0306 4.82318L19.9233 6.20079C16.588 8.00539 15.9362 10.346 15.6756 11.822C16.2126 11.5443 16.9156 11.4466 17.6047 11.5105C19.4091 11.6778 20.8312 13.159 20.8312 15C20.8312 16.933 19.2642 18.5 17.3312 18.5C16.2581 18.5 15.232 18.0095 14.5834 17.3211Z"></path>
                        </svg>
                        <span class="px-5">{!! $overview !!}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="50" height="50">
                            <path d="M19.4167 6.67891C20.4469 7.77257 21.0001 9 21.0001 10.9897C21.0001 14.4891 18.5436 17.6263 14.9695 19.1768L14.0768 17.7992C17.4121 15.9946 18.0639 13.6539 18.3245 12.178C17.7875 12.4557 17.0845 12.5533 16.3954 12.4895C14.591 12.3222 13.1689 10.8409 13.1689 9C13.1689 7.067 14.7359 5.5 16.6689 5.5C17.742 5.5 18.7681 5.99045 19.4167 6.67891ZM9.41669 6.67891C10.4469 7.77257 11.0001 9 11.0001 10.9897C11.0001 14.4891 8.54359 17.6263 4.96951 19.1768L4.07682 17.7992C7.41206 15.9946 8.06392 13.6539 8.32447 12.178C7.78747 12.4557 7.08452 12.5533 6.39539 12.4895C4.59102 12.3222 3.16895 10.8409 3.16895 9C3.16895 7.067 4.73595 5.5 6.66895 5.5C7.742 5.5 8.76814 5.99045 9.41669 6.67891Z"></path>
                        </svg>
                    </div>
                @endif
                <div class="row tiptap-editor max-w-full overflow-hidden">
                    <div class="tiptap ProseMirror" contenteditable="false">

                        {!! $renderRich($content) ?? '文章內容預覽' !!}
                    </div>
                </div>
            </div>
            <script>
                function moveCarousel(button, direction) {
                    const carouselComponent = button.closest('.carousel-components');
                    const carousel = carouselComponent.querySelector('.carousel-wrappers');
                    const slides = carousel.children;
                    const totalSlides = slides.length;
                    let currentIndex = parseInt(carousel.getAttribute('data-index')) || 0;

                    // 更新索引值根據方向
                    if (direction === 'prev') {
                        currentIndex = (currentIndex > 0) ? currentIndex - 1 : totalSlides - 1;
                    } else if (direction === 'next') {
                        currentIndex = (currentIndex < totalSlides - 1) ? currentIndex + 1 : 0;
                    }

                    // 更新 Carousel 位置
                    carousel.style.transform = `translateX(${-currentIndex * 100}%)`;

                    // 更新索引值到 data-index 上
                    carousel.setAttribute('data-index', currentIndex);

                    // 更新文字背景色
                    updateDescActive(carouselComponent, currentIndex);
                }

                function moveToIndex(textElement, index) {
                    const carouselComponent = textElement.closest('.carousel-components');
                    const carousel = carouselComponent.querySelector('.carousel-wrappers');

                    // 更新 Carousel 位置
                    carousel.style.transform = `translateX(${-index * 100}%)`;

                    // 更新index到 data-index 上
                    carousel.setAttribute('data-index', index);

                    //更新文字提示
                    updateDescActive(carouselComponent, index);
                }

                function updateDescActive(carouselComponent, activeIndex) {
                    const textItems = carouselComponent.querySelectorAll('.text-item');
                    textItems.forEach((item, index) => {
                        item.classList.toggle('active', index === activeIndex);
                    });
                }

            </script>
        </x-filament::modal>

    </div>

</x-dynamic-component>
