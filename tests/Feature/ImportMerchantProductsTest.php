<?php

use App\Actions\Merchants\ImportMerchantProductsAction;
use App\Imports\MerchantProductsImport;
use App\Jobs\EmbedProductJob;
use App\Models\Merchant;
use App\Models\MerchantProduct;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * @param  array<int, array<int, mixed>>  $rows  \u8CA1\u7B49\u60A8\u8981\u5F0A\u5165\u7684\u8CB7\u5546\u54C1\u8CA1\u75CB
 * @return \Illuminate\Http\UploadedFile
 */
function createTestXlsx(array $rows): UploadedFile
{
    // headingRow() = 2：Row 1 為標記行，Row 2 才是欄位名
    array_unshift($rows, array_fill(0, count($rows[0]), ''));

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray($rows, null, 'A1');

    $path = tempnam(sys_get_temp_dir(), 'merchant_import_') . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($path);

    return new UploadedFile($path, 'products.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
}

beforeEach(function () {
    Queue::fake();
    $this->merchant = Merchant::factory()->create();
    $this->action = new ImportMerchantProductsAction();
});

it('imports products from a valid XLSX file', function () {
    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU001', '智慧手錶', '智能穿戴設備', 'https://example.com/p1', 'https://example.com/img1.jpg', '199', 'electronics'],
        ['SKU002', '藍牙耳機', '無線藍牙耳機', 'https://example.com/p2', null, '99', 'electronics'],
    ]);

    $result = $this->action->execute($this->merchant, $file);

    expect($result['imported_count'])->toBe(2);
    expect(MerchantProduct::query()->where('merchant_id', $this->merchant->id)->count())->toBe(2);
});

it('dispatches EmbedProductJob for each imported product', function () {
    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU001', 'Product A', null, 'https://example.com/a', null, null, null],
        ['SKU002', 'Product B', null, 'https://example.com/b', null, null, null],
        ['SKU003', 'Product C', null, 'https://example.com/c', null, null, null],
    ]);

    $this->action->execute($this->merchant, $file);

    Queue::assertPushed(EmbedProductJob::class, 3);
});

it('stores correct payload in MerchantProduct', function () {
    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU-ABC', 'Test Watch', 'A test description', 'https://example.com/watch', 'https://example.com/watch.jpg', '299', 'watches'],
    ]);

    $this->action->execute($this->merchant, $file);

    $product = MerchantProduct::query()
        ->where('merchant_id', $this->merchant->id)
        ->first();

    expect($product->external_id)->toBe('SKU-ABC');
    expect($product->title)->toBe('Test Watch');
    expect($product->description)->toBe('A test description');
    expect($product->url)->toBe('https://example.com/watch');
    expect($product->image_url)->toBe('https://example.com/watch.jpg');
    expect($product->price)->toBe(299);
    expect($product->category)->toBe('watches');
});

it('replaces all existing products on re-import (full replacement)', function () {
    // 先種入兩個
    MerchantProduct::factory()->count(2)->create([
        'merchant_id' => $this->merchant->id,
    ]);

    expect(MerchantProduct::query()->where('merchant_id', $this->merchant->id)->count())->toBe(2);

    // 重新匯入一個
    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['NEW001', 'New Product', null, 'https://example.com/new', null, null, null],
    ]);

    $this->action->execute($this->merchant, $file);

    expect(MerchantProduct::query()->where('merchant_id', $this->merchant->id)->count())->toBe(1);
    expect(MerchantProduct::query()->where('merchant_id', $this->merchant->id)->first()->external_id)->toBe('NEW001');
});

it('imports products when file is a Filament-stored path string on local disk', function () {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['', '', '', '', '', '', ''],
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['LW001', 'Livewire Product', 'Via string path', 'https://example.com/lw', null, '50', 'gadgets'],
    ], null, 'A1');

    $filename = 'test_filament_import.xlsx';

    $writer = new Xlsx($spreadsheet);
    $writer->save(Storage::disk('local')->path($filename));

    $result = $this->action->execute($this->merchant, $filename);

    expect($result['imported_count'])->toBe(1);
    expect(MerchantProduct::query()->where('merchant_id', $this->merchant->id)->count())->toBe(1);
    expect(MerchantProduct::query()->where('merchant_id', $this->merchant->id)->first()->external_id)->toBe('LW001');

    Storage::disk('local')->delete($filename);
});

it('handles nullable optional fields gracefully', function () {
    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU-MIN', 'Minimal', '', 'https://example.com/min', '', '', ''],
    ]);

    $result = $this->action->execute($this->merchant, $file);

    expect($result['imported_count'])->toBe(1);

    $product = MerchantProduct::query()
        ->where('merchant_id', $this->merchant->id)
        ->first();

    expect($product->description)->toBeNull();
    expect($product->image_url)->toBeNull();
    expect($product->price)->toBeNull();
    expect($product->category)->toBeNull();
});

it('trims whitespace from url and image_url on import', function () {
    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU-TRIM', 'Trim Test', null, ' https://example.com/page ', ' https://cdn.example.com/img.jpg ', null, null],
    ]);

    $result = $this->action->execute($this->merchant, $file);

    expect($result['imported_count'])->toBe(1);

    $product = MerchantProduct::query()
        ->where('merchant_id', $this->merchant->id)
        ->first();

    expect($product->url)->toBe('https://example.com/page');
    expect($product->image_url)->toBe('https://cdn.example.com/img.jpg');
});

it('converts numeric external_id to string on import', function () {
    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        [100001, 'Numeric ID Product', null, 'https://example.com/num', null, '49', null],
    ]);

    $result = $this->action->execute($this->merchant, $file);

    expect($result['imported_count'])->toBe(1);

    $product = MerchantProduct::query()
        ->where('merchant_id', $this->merchant->id)
        ->first();

    expect($product->external_id)->toBe('100001');
});

it('updates only url and image_url without full replacement in metadata-only mode', function () {
    MerchantProduct::factory()->create([
        'merchant_id'     => $this->merchant->id,
        'external_id'     => 'SKU001',
        'title'           => 'Original Title',
        'description'     => 'Original Description',
        'url'             => 'https://example.com/original',
        'image_url'       => 'https://example.com/original.jpg',
        'embedded_at'     => now(),
        'qdrant_point_id' => null,
    ]);

    MerchantProduct::factory()->create([
        'merchant_id' => $this->merchant->id,
        'external_id' => 'SKU002',
        'title'       => 'Keep Me',
        'url'         => 'https://example.com/keep',
        'image_url'   => 'https://example.com/keep.jpg',
    ]);

    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU001', 'Should Be Ignored', 'Should Be Ignored', 'https://example.com/new-url', 'https://cdn.example.com/new-image.jpg', '999', 'ignored'],
    ]);

    $result = $this->action->execute($this->merchant, $file, MerchantProductsImport::MODE_METADATA_ONLY);

    expect($result['imported_count'])->toBe(1);
    expect(MerchantProduct::query()->where('merchant_id', $this->merchant->id)->count())->toBe(2);

    $updated = MerchantProduct::query()
        ->where('merchant_id', $this->merchant->id)
        ->where('external_id', 'SKU001')
        ->firstOrFail();

    expect($updated->url)->toBe('https://example.com/new-url')
        ->and($updated->image_url)->toBe('https://cdn.example.com/new-image.jpg')
        ->and($updated->title)->toBe('Original Title')
        ->and($updated->description)->toBe('Original Description');

    Queue::assertNothingPushed();
});

it('fails metadata-only mode when external_id does not exist for merchant', function () {
    MerchantProduct::factory()->create([
        'merchant_id' => $this->merchant->id,
        'external_id' => 'SKU001',
        'title'       => 'Existing Product',
        'url'         => 'https://example.com/existing',
    ]);

    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU-NOT-FOUND', 'Any', null, 'https://example.com/new-url', null, null, null],
    ]);

    expect(fn () => $this->action->execute($this->merchant, $file, MerchantProductsImport::MODE_METADATA_ONLY))
        ->toThrow(\Maatwebsite\Excel\Validators\ValidationException::class);
});

it('keeps existing image_url when metadata-only import updates only url', function () {
    MerchantProduct::factory()->create([
        'merchant_id' => $this->merchant->id,
        'external_id' => 'SKU001',
        'title'       => 'Product',
        'url'         => 'https://example.com/original',
        'image_url'   => 'https://example.com/original.jpg',
    ]);

    $file = createTestXlsx([
        ['external_id', 'title', 'description', 'url', 'image_url', 'price', 'category'],
        ['SKU001', 'Ignored', null, 'https://example.com/updated-url', '', null, null],
    ]);

    $result = $this->action->execute($this->merchant, $file, MerchantProductsImport::MODE_METADATA_ONLY);

    expect($result['imported_count'])->toBe(1);

    $product = MerchantProduct::query()
        ->where('merchant_id', $this->merchant->id)
        ->where('external_id', 'SKU001')
        ->firstOrFail();

    expect($product->url)->toBe('https://example.com/updated-url')
        ->and($product->image_url)->toBe('https://example.com/original.jpg');
});
