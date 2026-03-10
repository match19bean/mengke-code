<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('home', absolute: false). '?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('email verification redirects to post verification target before pending target', function () {
    $user = User::factory()->unverified()->create();

    $postVerificationRedirect = route('platform.shop.index', absolute: false);
    $pendingVerificationRedirect = route('platform.shop.cart', absolute: false);

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)
        ->withSession([
            'url.post_verification_redirect' => $postVerificationRedirect,
            'url.pending_verification'       => $pendingVerificationRedirect,
        ])
        ->get($verificationUrl)
        ->assertRedirect($postVerificationRedirect);

    expect(session('url.post_verification_redirect'))->toBeNull()
        ->and(session('url.pending_verification'))->toBeNull();
});

test('email verification falls back to home when stored redirects are invalid', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)
        ->withSession([
            'url.post_verification_redirect' => 'https://evil.example/attack',
            'url.pending_verification'       => 'https://phishing.example/redirect',
        ])
        ->get($verificationUrl)
        ->assertRedirect(route('home', absolute: false).'?verified=1');
});
