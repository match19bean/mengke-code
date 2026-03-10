<x-jenny-lei.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <!-- News-Lists Start -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 500px;">
                <h2 class="d-inline-block text-custom text-uppercase border-bottom border-5">最新消息</h2>
            </div>
            <div class="row g-5">
                @foreach($news as $item)
                    <div class="col-lg-6">
                        <div class="bg-light rounded overflow-hidden">
                            @if($item?->getFirstMedia('news'))
                                {{ $item->getFirstMedia('news')?->img('webp', ['alt' => $item->title, 'width' => '100%', 'height' => '400px']) }}
                            @else
                                <img class="lazy" width="100%" , height="400px"
                                     data-original="{{ asset('jenny-lei/img/news-default.webp') }}">
                            @endif
                            <div class="p-4">
                                <a class="h3 d-block mb-3" style="height:100px"
                                   href="{{ route('jenny.news.show', ['id' => $item->id]) }}">{{ Str::limit($item->title) }}</a>
                                <p class="m-0">{!! $item->short_content !!}</p>
                            </div>
                            <div class="d-flex justify-content-between border-top p-4">
                                <div class="d-flex align-items-center">
                                    <img class="rounded-circle me-2 lazy belongs-to-employee-img"
                                         data-original="{{ $item->belongsToEmployee->getFirstMediaUrl('news', 'webp')}}"
                                         alt="{{ $item->belongsToEmployee->title }}" width="25" height="25">
                                    <small>{{ $item->belongsToEmployee->title }}</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <small class="ms-3">建立日期：{{ $item->created_at }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                {{ $news->links('vendor.pagination.bootstrap-5') }}
            </div>
        </div>
    </div>
    <!-- News-Lists End -->
</x-jenny-lei.index>