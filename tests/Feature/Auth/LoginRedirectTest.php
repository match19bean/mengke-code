<?php

use App\Models\Product;
use App\Models\User;

it('returns intended url after login when request expects json', function (): void {
    $product = Product::factory()->create();
    $user = User::factory()->create();

    $intendedUrl = route('platform.book.show', $product, absolute: false);

    $this->withHeader('referer', $intendedUrl)
        ->get(route('login'))
        ->assertOk();

    $response = $this->postJson(route('login'), [
        'email'    => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJson([
            'redirect' => $intendedUrl,
        ]);
});

it('falls back to home url when no intended page exists', function (): void {
    $user = User::factory()->create();

    $response = $this->postJson(route('login'), [
        'email'    => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJson([
            'redirect' => route('home', absolute: false),
        ]);
});
