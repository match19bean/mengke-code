<x-yunwu.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <section class="py-24">
        <div class="container items-center max-w-(--breakpoint-xl) px-4 py-8 mx-auto lg:grid lg:grid-cols-5 lg:py-24 lg:px-6">
            <div class="flex flex-wrap justify-center -mx-4 col-span-4 col-start-1 mb-8">
                <div class="w-full px-4">
                    <div class="fadeInUp relative overflow-hidden rounded">
                        @if($news?->getFirstMedia('news'))
                            {{ $news->getFirstMedia('news')?->img('webp', ['alt' => $news->title, 'width' => '100%']) }}
                        @endif
                    </div>
                    {{-- tag --}}
                    <div class="flex flex-wrap items-center -mx-4">
                        <div class="w-full px-4 md:w-1/2">
                            <div class="flex flex-wrap items-center gap-3 mb-8 fadeInUp md:mb-0">
                                <a
                                        href="#"
                                        class="block rounded-md bg-primary/[0.08] px-[14px] py-[5px] text-base text-dark hover:bg-primary hover:text-white"
                                >
                                    {{ $news->start_date }}
                                </a>
                            </div>
                        </div>
                    </div>
                    {{--content--}}
                    <div class="flex flex-wrap -mx-4">
                        <div class="w-full px-4">
                            <div>
                                <h2 class="fadeInUp mb-8 text-2xl font-bold text-dark sm:text-3xl md:text-[35px] md:leading-[1.28]">
                                    {{ $news->title }}
                                </h2>
                                <div class="mb-6 text-base fadeInUp text-body-color dark:text-dark-6">
                                    <x-tiptap :content="$news->content"/>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-yunwu.index>