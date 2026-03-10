<?php

use App\Enums\MerchantStatus;
use App\Models\Merchant;
use App\Models\MerchantApiKey;
use App\Models\MerchantProduct;
use Illuminate\Support\Facades\Hash;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

describe('Merchant', function () {
    it('can be created via factory', function () {
        $merchant = Merchant::factory()->create();

        expect($merchant)->toBeInstanceOf(Merchant::class);
        expect($merchant->id)->toBeGreaterThan(0);
        expect($merchant->name)->not->toBeEmpty();
        expect($merchant->slug)->not->toBeEmpty();
        expect($merchant->status)->toBe(MerchantStatus::Active);
    });

    it('casts allowed_domains as array', function () {
        $domains = ['shop.example.com', 'store.example.com'];
        $merchant = Merchant::factory()->create(['allowed_domains' => $domains]);

        expect($merchant->allowed_domains)->toBe($domains);
    });

    it('casts theme_config as array', function () {
        $merchant = Merchant::factory()->create();

        expect($merchant->theme_config)->toBeArray();
        expect($merchant->theme_config)->toHaveKey('primary_color');
    });

    it('casts status as MerchantStatus enum', function () {
        $merchant = Merchant::factory()->pending()->create();

        expect($merchant->status)->toBe(MerchantStatus::Pending);
    });

    it('soft deletes', function () {
        $merchant = Merchant::factory()->create();
        $merchant->delete();

        expect(Merchant::withTrashed()->find($merchant->id))->not->toBeNull();
        expect(Merchant::find($merchant->id))->toBeNull();
    });

    it('has products relationship', function () {
        $merchant = Merchant::factory()->create();
        MerchantProduct::factory()->for($merchant)->count(3)->create();

        expect($merchant->products()->count())->toBe(3);
    });

    it('has apiKeys relationship', function () {
        $merchant = Merchant::factory()->create();
        MerchantApiKey::factory()->for($merchant)->count(2)->create();

        expect($merchant->apiKeys()->count())->toBe(2);
    });

    it('has user relationship', function () {
        $merchant = Merchant::factory()->create();

        expect($merchant->user)->not->toBeNull();
        expect($merchant->user->id)->toBe($merchant->user_id);
    });

    it('cascades delete to products and api keys', function () {
        $merchant = Merchant::factory()->create();
        MerchantProduct::factory()->for($merchant)->create();
        MerchantApiKey::factory()->for($merchant)->create();

        $merchant->forceDelete();

        expect(MerchantProduct::where('merchant_id', $merchant->id)->count())->toBe(0);
        expect(MerchantApiKey::where('merchant_id', $merchant->id)->count())->toBe(0);
    });
});

describe('MerchantProduct', function () {
    it('can be created via factory', function () {
        $product = MerchantProduct::factory()->create();

        expect($product)->toBeInstanceOf(MerchantProduct::class);
        expect($product->external_id)->not->toBeEmpty();
        expect($product->merchant_id)->toBeGreaterThan(0);
    });

    it('can be created with embedded state', function () {
        $product = MerchantProduct::factory()->embedded()->create();

        expect($product->qdrant_point_id)->not->toBeNull();
        expect($product->embedded_at)->not->toBeNull();
    });

    it('casts attributes as array', function () {
        $product = MerchantProduct::factory()->create();

        expect($product->attributes)->toBeArray();
        expect($product->attributes)->toHaveKey('color');
    });

    it('enforces unique merchant_id + external_id', function () {
        $merchant = Merchant::factory()->create();
        MerchantProduct::factory()->for($merchant)->create(['external_id' => 'SKU001']);

        expect(function () use ($merchant) {
            MerchantProduct::factory()->for($merchant)->create(['external_id' => 'SKU001']);
        })->toThrow(Illuminate\Database\QueryException::class);
    });

    it('belongs to merchant', function () {
        $merchant = Merchant::factory()->create();
        $product = MerchantProduct::factory()->for($merchant)->create();

        expect($product->merchant->id)->toBe($merchant->id);
    });
});

describe('MerchantApiKey', function () {
    it('can be created via factory', function () {
        $key = MerchantApiKey::factory()->create();

        expect($key)->toBeInstanceOf(MerchantApiKey::class);
        expect($key->public_key)->toStartWith('pk_');
        expect($key->is_active)->toBeTrue();
    });

    it('can be created with inactive state', function () {
        $key = MerchantApiKey::factory()->inactive()->create();

        expect($key->is_active)->toBeFalse();
    });

    it('can be created with expired state', function () {
        $key = MerchantApiKey::factory()->expired()->create();

        expect($key->expires_at)->not->toBeNull();
        expect($key->expires_at->isPast())->toBeTrue();
    });

    it('secret_key_hash is hashed', function () {
        $key = MerchantApiKey::factory()->create();

        expect($key->secret_key_hash)->not->toStartWith('sk_');
        expect(strlen($key->secret_key_hash))->toBeGreaterThan(50);
    });

    it('belongs to merchant', function () {
        $merchant = Merchant::factory()->create();
        $key = MerchantApiKey::factory()->for($merchant)->create();

        expect($key->merchant->id)->toBe($merchant->id);
    });

    it('can rotate secret key and only keep hash in database', function () {
        $key = MerchantApiKey::factory()->create();
        $oldHash = $key->secret_key_hash;

        $newSecret = $key->rotateSecretKey();
        $key->refresh();

        expect($newSecret)->toStartWith('sk_')
            ->and($key->secret_key_hash)->not->toBe($oldHash)
            ->and(Hash::check($newSecret, $key->secret_key_hash))->toBeTrue();
    });
});
