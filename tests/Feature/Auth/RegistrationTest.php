<?php

use App\Models\Product;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name'                  => 'Test User',
        'email'                 => 'test@example.com',
        'password'              => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('registration screen stores pre-registration redirect target', function () {
    $product = Product::factory()->create();
    $targetPath = route('platform.book.show', $product, absolute: false);

    $this->withHeader('referer', $targetPath)
        ->get(route('register'))
        ->assertOk();

    expect(session('url.post_verification_redirect'))->toBe($targetPath);
});

test('registration screen keeps existing intended target when coming from login page', function () {
    $product = Product::factory()->create();
    $targetPath = route('platform.book.show', $product, absolute: false);

    $this->withHeader('referer', $targetPath)
        ->get(route('login'))
        ->assertOk();

    $this->withHeader('referer', route('login', absolute: false))
        ->get(route('register'))
        ->assertOk();

    expect(session('url.post_verification_redirect'))->toBe($targetPath);
});
