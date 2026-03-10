<x-jenny-lei.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <!-- News-Lists Start -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 500px;">
                <h5 class="d-inline-block text-custom text-uppercase border-bottom border-5">團隊成員</h5>
            </div>
            <div class="row g-5">
                @foreach($teamLists as $member)
                    <div class="col-lg-6 team-item">
                        <div class="row g-0 bg-light rounded overflow-hidden">
                            <div class="col-12 col-sm-5 h-100">
                                {{--                                {{ $member->getFirstMedia('news')?->img('webp', ['alt' => $ad->title, 'width' => '100%', 'height' => '350px']) }}--}}
                                <img class="img-fluid" src="{{ $member->getFirstMediaUrl('news') }}"
                                     style="object-fit: cover;" alt="{{ $member->title }}">
                            </div>
                            <div class="col-12 col-sm-7 h-100 d-flex flex-column">
                                <div class="p-4">
                                    <h3>{{ $member->title }}</h3>
                                    <div class="m-0">
                                        <x-tiptap :content="$member->content" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                {{ $teamLists->links('vendor.pagination.bootstrap-5') }}
            </div>
        </div>
    </div>
    <!-- News-Lists End -->
</x-jenny-lei.index>
