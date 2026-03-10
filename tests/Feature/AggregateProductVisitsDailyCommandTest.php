<?php

use App\Enums\ProductTypeEnum;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\artisan;

it('aggregates daily product visit metrics', function (): void {
    $request = Request::create('/visit-metrics', 'GET');
    app()->instance('request', $request);

    $user = User::factory()->create();
    $ebook = Product::factory()->create(['type' => ProductTypeEnum::EPUB_FLOATING]);
    $audio = Product::factory()->create(['type' => ProductTypeEnum::AUDIO_BOOK]);

    $dayOne = '2026-02-01 12:00:00';
    $dayTwo = '2026-02-02 14:00:00';

    $visitOne = $ebook->createVisitLog($user);
    $visitOne->update(['created_at' => $dayOne, 'updated_at' => $dayOne]);

    $visitTwo = $ebook->createVisitLog($user);
    $visitTwo->update(['created_at' => $dayOne, 'updated_at' => $dayOne]);

    $visitThree = $audio->createVisitLog($user);
    $visitThree->update(['created_at' => $dayOne, 'updated_at' => $dayOne]);

    $visitFour = $ebook->createVisitLog($user);
    $visitFour->update(['created_at' => $dayTwo, 'updated_at' => $dayTwo]);

    artisan('app:aggregate-product-visits-daily', ['--date' => '2026-02-01'])->assertSuccessful();
    artisan('app:aggregate-product-visits-daily', ['--date' => '2026-02-02'])->assertSuccessful();

    $morphType = app(Product::class)->getMorphClass();

    $ebookDayOne = DB::table('product_visit_daily_metrics')
        ->where('visitable_type', $morphType)
        ->where('visitable_id', $ebook->id)
        ->where('date', '2026-02-01')
        ->first();

    expect($ebookDayOne)->not->toBeNull();
    expect($ebookDayOne->visits_count)->toBe(2);

    $audioDayOne = DB::table('product_visit_daily_metrics')
        ->where('visitable_type', $morphType)
        ->where('visitable_id', $audio->id)
        ->where('date', '2026-02-01')
        ->first();

    expect($audioDayOne)->not->toBeNull();
    expect($audioDayOne->visits_count)->toBe(1);

    $ebookDayTwo = DB::table('product_visit_daily_metrics')
        ->where('visitable_type', $morphType)
        ->where('visitable_id', $ebook->id)
        ->where('date', '2026-02-02')
        ->first();

    expect($ebookDayTwo)->not->toBeNull();
    expect($ebookDayTwo->visits_count)->toBe(1);
});
