<?php

use App\Models\Merchant;
use App\Models\MerchantApiKey;
use App\Services\MerchantJwtService;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->merchant = Merchant::factory()->active()->create();
    $this->secretKey = 'sk_server_write_secret';
    $this->apiKey = MerchantApiKey::factory()->create([
        'merchant_id'     => $this->merchant->id,
        'secret_key_hash' => Hash::make($this->secretKey),
        'scopes'          => ['widget:read', 'catalog:write'],
    ]);
});

it('issues server write token when key and secret are valid', function (): void {
    $response = $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => $this->apiKey->public_key,
        'secret_key' => $this->secretKey,
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['token', 'expires_in', 'meta' => ['request_id']])
        ->assertHeader('X-Request-ID');

    $claims = app(MerchantJwtService::class)->decode((string) $response->json('token'));

    expect($claims['token_type'])->toBe('server_write')
        ->and($claims['scopes'])->toContain('catalog:write');
});

it('applies dedicated rate limiter on server-token endpoint', function (): void {
    config()->set('widget.rate_limits.server_token_exchange', 1);

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
        ->postJson('/api/widget/v1/auth/server-token', [
            'public_key' => $this->apiKey->public_key,
            'secret_key' => $this->secretKey,
        ])
        ->assertOk();

    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
        ->postJson('/api/widget/v1/auth/server-token', [
            'public_key' => $this->apiKey->public_key,
            'secret_key' => $this->secretKey,
        ])
        ->assertStatus(429);
});

it('returns invalid_key for unknown public key', function (): void {
    $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => 'pk_invalid',
        'secret_key' => $this->secretKey,
    ])
        ->assertUnauthorized()
        ->assertJsonPath('error', 'invalid_key');
});

it('returns invalid_secret for wrong secret key', function (): void {
    $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => $this->apiKey->public_key,
        'secret_key' => 'sk_wrong_secret',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('error', 'invalid_secret');
});

it('returns key_expired for expired key', function (): void {
    $this->apiKey->update([
        'expires_at' => now()->subMinute(),
    ]);

    $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => $this->apiKey->public_key,
        'secret_key' => $this->secretKey,
    ])
        ->assertUnauthorized()
        ->assertJsonPath('error', 'key_expired');
});

it('returns key_scope_forbidden when key has no catalog write scope', function (): void {
    $this->apiKey->update([
        'scopes' => ['widget:read'],
    ]);

    $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => $this->apiKey->public_key,
        'secret_key' => $this->secretKey,
    ])
        ->assertForbidden()
        ->assertJsonPath('error', 'key_scope_forbidden');
});

it('invalidates old secret after rotate and accepts new secret', function (): void {
    $oldSecret = $this->secretKey;
    $newSecret = $this->apiKey->rotateSecretKey();

    $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => $this->apiKey->public_key,
        'secret_key' => $oldSecret,
    ])
        ->assertUnauthorized()
        ->assertJsonPath('error', 'invalid_secret');

    $this->postJson('/api/widget/v1/auth/server-token', [
        'public_key' => $this->apiKey->public_key,
        'secret_key' => $newSecret,
    ])
        ->assertOk()
        ->assertJsonPath('success', true);
});
