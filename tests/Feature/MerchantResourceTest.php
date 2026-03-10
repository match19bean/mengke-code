<?php

use App\Filament\Resources\Merchant\Pages\ManageMerchants;
use App\Filament\Resources\MerchantApiKey\Pages\ManageMerchantApiKeys;
use App\Filament\Resources\MerchantProduct\Pages\ManageMerchantProducts;
use App\Models\Merchant;
use App\Models\MerchantApiKey;
use App\Models\MerchantProduct;
use Tests\Support\CreatesTestUsers;

uses(CreatesTestUsers::class);

beforeEach(function () {
    $this->company = $this->createTestingCompany();
    $this->admin = $this->createSuperAdminUser($this->company);
});

// ── Merchant ──────────────────────────────

it('管理員可以看到商家列表', function () {
    $merchants = Merchant::factory()->count(3)->create();

    $this->actingAs($this->admin)
        ->livewire(ManageMerchants::class)
        ->assertCanSeeTableRecords($merchants);
});

it('管理員可以建立新商家', function () {
    $this->actingAs($this->admin)
        ->livewire(ManageMerchants::class)
        ->callAction('create', [
            'user_id'       => $this->admin->id,
            'name'          => 'Test Merchant',
            'slug'          => 'test-merchant',
            'email'         => 'merchant@example.com',
            'status'        => 'active',
            'product_limit' => 5000,
        ])
        ->assertNotified();

    expect(Merchant::query()->where('slug', 'test-merchant')->exists())->toBeTrue();
});

it('管理員可以刪除商家', function () {
    $merchant = Merchant::factory()->create();

    $this->actingAs($this->admin)
        ->livewire(ManageMerchants::class)
        ->callTableAction('delete', $merchant)
        ->assertNotified();

    expect(Merchant::query()->withTrashed()->find($merchant->id)->trashed())->toBeTrue();
});

// ── MerchantProduct ──────────────────────

it('管理員可以看到商家商品列表', function () {
    $merchant = Merchant::factory()->create();
    $products = MerchantProduct::factory()->count(2)->create([
        'merchant_id' => $merchant->id,
    ]);

    $this->actingAs($this->admin)
        ->livewire(ManageMerchantProducts::class)
        ->assertCanSeeTableRecords($products);
});

it('商品列表中可搜尋商品標題', function () {
    $merchant = Merchant::factory()->create();
    $target = MerchantProduct::factory()->create([
        'merchant_id' => $merchant->id,
        'title'       => 'UniqueSearchTitle',
    ]);
    $other = MerchantProduct::factory()->create([
        'merchant_id' => $merchant->id,
        'title'       => 'OtherProduct',
    ]);

    $this->actingAs($this->admin)
        ->livewire(ManageMerchantProducts::class)
        ->searchTable('UniqueSearchTitle')
        ->assertCanSeeTableRecords([$target])
        ->assertCanNotSeeTableRecords([$other]);
});

// ── MerchantApiKey ───────────────────────

it('管理員可以看到 API Key 列表', function () {
    $merchant = Merchant::factory()->create();
    $keys = MerchantApiKey::factory()->count(2)->create([
        'merchant_id' => $merchant->id,
    ]);

    $this->actingAs($this->admin)
        ->livewire(ManageMerchantApiKeys::class)
        ->assertCanSeeTableRecords($keys);
});

it('管理員建立 API Key 後會收到僅顯示一次的 secret 通知', function () {
    $merchant = Merchant::factory()->create();

    $this->actingAs($this->admin)
        ->livewire(ManageMerchantApiKeys::class)
        ->callAction('create', [
            'merchant_id' => $merchant->id,
            'name'        => 'Server Key',
            'scopes'      => ['widget:read', 'catalog:write'],
            'is_active'   => true,
        ])
        ->assertNotified('Secret Key 已產生（僅顯示一次）');

    $key = MerchantApiKey::query()
        ->where('merchant_id', $merchant->id)
        ->where('name', 'Server Key')
        ->first();

    expect($key)->not->toBeNull()
        ->and($key?->secret_key_hash)->not->toBeNull()
        ->and($key?->secret_key_hash)->not->toStartWith('sk_');
});

it('管理員可以刪除 API Key', function () {
    $merchant = Merchant::factory()->create();
    $key = MerchantApiKey::factory()->create([
        'merchant_id' => $merchant->id,
    ]);

    $this->actingAs($this->admin)
        ->livewire(ManageMerchantApiKeys::class)
        ->callTableAction('delete', $key)
        ->assertNotified();

    expect(MerchantApiKey::query()->find($key->id))->toBeNull();
});

it('管理員可以一鍵重發 API Key secret', function () {
    $merchant = Merchant::factory()->create();
    $key = MerchantApiKey::factory()->create([
        'merchant_id' => $merchant->id,
    ]);
    $oldHash = $key->secret_key_hash;

    $this->actingAs($this->admin)
        ->livewire(ManageMerchantApiKeys::class)
        ->callTableAction('rotateSecretKey', $key)
        ->assertNotified();

    $key->refresh();
    expect($key->secret_key_hash)->not->toBe($oldHash);
});
