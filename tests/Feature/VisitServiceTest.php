<?php

use App\Models\Product;
use App\Models\User;
use App\Services\VisitService;
use Illuminate\Http\Request;

it('熱門訪問排序', function (): void {
    $request = Request::create('/top-visited', 'GET');
    app()->instance('request', $request);

    $user = User::factory()->create();
    [$first, $second, $third] = Product::factory()->count(3)->create();

    foreach (range(1, 3) as $_) {
        $first->createVisitLog($user);
    }
    foreach (range(1, 2) as $_) {
        $second->createVisitLog($user);
    }
    $third->createVisitLog($user);

    $service = new VisitService();
    $results = $service->getTopVisited($first, limit: 2);

    expect($results)->toHaveCount(2);
    expect($results->first()->getKey())->toBe($first->getKey());
    expect($results->get(1)->getKey())->toBe($second->getKey());
    expect($results->pluck('visits_count'))->toEqual(collect([3, 2]));
});

it('訪問不足時補最新商品', function (): void {
    $request = Request::create('/top-visited-fill', 'GET');
    app()->instance('request', $request);

    $user = User::factory()->create();
    $products = Product::factory()->count(5)->create();

    $products[0]->createVisitLog($user);
    $products[1]->createVisitLog($user);

    $service = new VisitService();
    $results = $service->getTopVisited($products[0], limit: 4, fillWithLatestRecords: true);

    expect($results)->toHaveCount(4);
    expect($results->take(2)->pluck('id')->sort()->values())
        ->toEqual(collect([$products[0]->id, $products[1]->id])->sort()->values());

    $filled = $results->skip(2);
    expect($filled->pluck('visits_count')->unique()->values())->toEqual(collect([0]));
    expect($results->pluck('id')->unique()->count())->toBe(4);
});

it('可依商品類型過濾熱門訪問', function (): void {
    $request = Request::create('/top-visited-type', 'GET');
    app()->instance('request', $request);

    $user = User::factory()->create();
    $ebook = Product::factory()->create(['type' => \App\Enums\ProductTypeEnum::EPUB_FLOATING]);
    $audio = Product::factory()->create(['type' => \App\Enums\ProductTypeEnum::AUDIO_BOOK]);

    expect($ebook->type)->toBe(\App\Enums\ProductTypeEnum::EPUB_FLOATING);
    expect($audio->type)->toBe(\App\Enums\ProductTypeEnum::AUDIO_BOOK);

    $ebook->createVisitLog($user);
    $audio->createVisitLog($user);

    $service = new VisitService();

    $onlyEbook = $service->getTopVisited(
        model: $ebook,
        limit: 5,
        fillWithLatestRecords: false,
        baseQuery: Product::query()->where('type', \App\Enums\ProductTypeEnum::EPUB_FLOATING->value),
        types: [\App\Enums\ProductTypeEnum::EPUB_FLOATING]
    );

    expect($onlyEbook->pluck('id'))->toContain($ebook->id);
    expect($onlyEbook->pluck('type')->unique()->values())
        ->toEqual(collect([\App\Enums\ProductTypeEnum::EPUB_FLOATING]));
});

it('熱門訪問可忽略其他類型的高流量商品', function (): void {
    $request = Request::create('/top-visited-type-ignore', 'GET');
    app()->instance('request', $request);

    $user = User::factory()->create();
    $ebook = Product::factory()->create(['type' => \App\Enums\ProductTypeEnum::EPUB_FLOATING]);
    $audio = Product::factory()->create(['type' => \App\Enums\ProductTypeEnum::AUDIO_BOOK]);

    foreach (range(1, 3) as $_) {
        $ebook->createVisitLog($user);
    }

    foreach (range(1, 8) as $_) {
        $audio->createVisitLog($user);
    }

    $service = new VisitService();

    $onlyEbook = $service->getTopVisited(
        model: $ebook,
        limit: 5,
        fillWithLatestRecords: false,
        baseQuery: Product::query()->where('type', \App\Enums\ProductTypeEnum::EPUB_FLOATING->value),
        types: [\App\Enums\ProductTypeEnum::EPUB_FLOATING]
    );

    expect($onlyEbook->pluck('id'))->toContain($ebook->id);
    expect($onlyEbook->pluck('id'))->not()->toContain($audio->id);
});

it('指定類型但無符合紀錄時回傳空集合', function (): void {
    $request = Request::create('/top-visited-type-empty', 'GET');
    app()->instance('request', $request);

    $user = User::factory()->create();
    $ebook = Product::factory()->create(['type' => \App\Enums\ProductTypeEnum::EPUB_FLOATING]);

    $ebook->createVisitLog($user);

    $service = new VisitService();

    $results = $service->getTopVisited(
        model: $ebook,
        limit: 3,
        fillWithLatestRecords: false,
        baseQuery: Product::query()->where('type', \App\Enums\ProductTypeEnum::AUDIO_BOOK->value),
        types: [\App\Enums\ProductTypeEnum::AUDIO_BOOK]
    );

    expect($results)->toHaveCount(0);
});
