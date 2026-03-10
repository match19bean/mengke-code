<x-yunwu.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <section class="py-24 bg-cover bg-center">
        <div class="max-w-(--breakpoint-xl) px-4 pb-8 mx-auto lg:px-6 ">
            <div class="flex flex-row flex-wrap">
                <!-- Left -->
                <div class="shrink max-w-full w-full">
                    <div class="container lg:mb-12">
                        <div class="flex flex-wrap items-center -mx-4">
                            <div class="w-full px-4">
                                <div class="text-center">
                                    <ul class="flex items-center justify-center gap-[10px]">
                                        @foreach( $newsCategories as $k => $categoryName)
                                            <li>
                                                <a @class([
                                                    'flex',
                                                    'items-center',
                                                    'gap-[10px]',
                                                    'text-lg',
                                                    'font-semibold',
                                                    'text-orange-500' => $k == $categoryId,
                                                    'text-dark' => $k != $categoryId])
                                                   href="{{ route('yunwu.news.category.index', ['categoryId' => $k ]) }}">
                                                    {{ $categoryName }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-row flex-wrap">
                        @foreach($news as $item)
                            <div class="shrink max-w-full w-full sm:w-1/3 px-3 pb-3 pt-3 sm:pt-0 border-b-2
                        sm:border-b-0 border-dotted border-gray-100">
                                <div class="flex flex-row sm:block hover-img">
                                    <a href="{{ route('yunwu.news.show', ['id' => $item->id]) }}">
                                        <div class="h-64">
                                            @php $media = $item?->getFirstMedia('news') ?? $item?->getFirstMedia('tiptap-media') @endphp
                                            @if($media)
                                                {{  $media->img('webp', ['alt' => $item->title])  }}
                                            @else
                                                <img class="lazy mx-auto h-full"
                                                     data-original="{{ asset('yunwu/img/events-default.webp') }}"
                                                     alt="{{ $item->title }}">
                                            @endif
                                        </div>
                                        <div class="py-0 sm:py-3 pl-3 sm:pl-0">
                                            <h3 class="text-lg font-bold leading-tight mb-2">
                                                {{ $item->title }}
                                            </h3>
                                            <span class="inline-block h-3 border-l-2 border-red-600 mr-2"></span>{{ $item->start_date }}
                                            <p class="hidden md:block text-gray-600 leading-tight mb-1">{{ $item->short_content }}</p>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{ $news->links() }}
                </div>
            </div>
        </div>
    </section>
</x-yunwu.index>