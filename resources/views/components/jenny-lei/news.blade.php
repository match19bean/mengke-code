<x-jenny-lei.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <!-- News Start -->
    <div class="container py-5">
        <div class="row g-5">
            <div class="col-lg-12">
                <div class="mb-5">
                    @if($news?->getFirstMedia('news'))
                        {{ $news->getFirstMedia('news')?->img('webp', ['alt' => $news->title, 'width' => '100%']) }}
                    @else
                        <img class="lazy" style="max-height: 400px" width="100%"
                             data-original="{{ asset('jenny-lei/img/news-default.webp') }}">
                    @endif
                    <h1 class="mb-4">{{ $news->title }}</h1>
                    <div class="d-flex justify-content-between bg-light rounded p-4 mt-4 mb-4">
                        <div class="d-flex align-items-center">
                            <img class="rounded-circle me-2 lazy belongs-to-employee-img"
                                 data-original="{{ $news->belongsToEmployee?->getFirstMediaUrl('news', 'webp')}}"
                                 alt="{{ $news->belongsToEmployee?->title }}" width="40" height="40">
                            <span>{{ $news->belongsToEmployee?->title }}</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <small class="ms-3">建立日期：{{ $news->start_date }}</small>
                        </div>
                    </div>
                    <x-tiptap :content="$news->content"/>
                </div>
            </div>
        </div>
    </div>
    <!-- News End -->
</x-jenny-lei.index>