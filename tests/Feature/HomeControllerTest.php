<?php

use App\Enums\OrderStatusEnum;
use App\Enums\ProductTypeEnum;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Cache::flush();
});

it('首頁暢銷商品分別使用電子書與有聲書銷售排行', function () {
    $user = User::factory()->create();

    $ebooks = Product::factory()
        ->count(3)
        ->sequence(fn ($sequence) => [
            'title'      => '電子書排行 ' . $sequence->index,
            'type'       => ProductTypeEnum::EPUB_FLOATING,
            'start_date' => now()->subDays($sequence->index),
        ])
        ->create([
            'created_by' => $user->id,
            'company_id' => $user->company_id,
        ]);

    $audio = Product::factory()->create([
        'title'      => '有聲書排行',
        'type'       => ProductTypeEnum::AUDIO_BOOK,
        'start_date' => now()->subDay(),
        'created_by' => $user->id,
        'company_id' => $user->company_id,
    ]);

    $ebooks->values()->each(function (Product $product, int $index) use ($user) {
        $detail = new OrderDetail();
        $detail->order_id = $index + 1;
        $detail->order_number = str_pad((string) ($index + 1), 10, '0', STR_PAD_LEFT);
        $detail->product_id = $product->id;
        $detail->product_type = $product->type;
        $detail->company_id = $product->company_id;
        $detail->title = $product->title;
        $detail->qty = 30 - $index;
        $detail->list_price = $product->list_price;
        $detail->sales_price = $product->list_price;
        $detail->status = OrderStatusEnum::COMPLETE;
        $detail->created_by = $user->id;
        $detail->save();
    });

    $audioDetail = new OrderDetail();
    $audioDetail->order_id = 999;
    $audioDetail->order_number = str_pad('999', 10, '0', STR_PAD_LEFT);
    $audioDetail->product_id = $audio->id;
    $audioDetail->product_type = $audio->type;
    $audioDetail->company_id = $audio->company_id;
    $audioDetail->title = $audio->title;
    $audioDetail->qty = 999;
    $audioDetail->list_price = $audio->list_price;
    $audioDetail->sales_price = $audio->list_price;
    $audioDetail->status = OrderStatusEnum::COMPLETE;
    $audioDetail->created_by = $user->id;
    $audioDetail->save();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
            ->component('Home/Index')
            ->where('topSellingEBookProducts.0.id', $ebooks->first()->id)
            ->where('topSellingEBookProducts.1.id', $ebooks->get(1)->id)
            ->where('topSellingEBookProducts.2.id', $ebooks->get(2)->id)
            ->where('topSellingEBookProducts', fn ($products) => ! collect($products)->contains('id', $audio->id))
            ->where('topSellingAudioProducts.0.id', $audio->id)
            ->where('topSellingAudioProducts', fn ($products) => collect($products)->contains('id', $audio->id))
        );
});
