<?php

use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('settings seeder creates all menu settings', function () {
    $this->seed(SettingsSeeder::class);

    $settings = DB::table('settings')->where('group', 'menu')->get();

    expect($settings)->toHaveCount(3);

    $names = $settings->pluck('name')->toArray();
    expect($names)->toContain('main_menu');
    expect($names)->toContain('shop_menu');
    expect($names)->toContain('posts_menu');
});

test('main menu setting has correct structure', function () {
    $this->seed(SettingsSeeder::class);

    $setting = DB::table('settings')
        ->where('group', 'menu')
        ->where('name', 'main_menu')
        ->first();

    expect($setting)->not->toBeNull();
    expect($setting->locked)->toBe(0);

    $payload = json_decode($setting->payload, true);
    expect($payload)->toBeArray();
    expect($payload)->toHaveCount(4);
    expect($payload[0])->toHaveKeys(['title', 'slug', 'active']);
    expect($payload[0]['title'])->toBe('解鎖市集');
});

test('shop menu setting has correct structure', function () {
    $this->seed(SettingsSeeder::class);

    $setting = DB::table('settings')
        ->where('group', 'menu')
        ->where('name', 'shop_menu')
        ->first();

    expect($setting)->not->toBeNull();
    $payload = json_decode($setting->payload, true);
    expect($payload)->toHaveCount(5);
    expect($payload[0]['title'])->toBe('熱門暢銷');
});

test('posts menu setting has correct structure', function () {
    $this->seed(SettingsSeeder::class);

    $setting = DB::table('settings')
        ->where('group', 'menu')
        ->where('name', 'posts_menu')
        ->first();

    expect($setting)->not->toBeNull();
    $payload = json_decode($setting->payload, true);
    expect($payload)->toHaveCount(4);
    expect($payload[0]['title'])->toBe('首頁');
});

test('seeder can run multiple times without duplicating data', function () {
    $this->seed(SettingsSeeder::class);
    $this->seed(SettingsSeeder::class);

    $settings = DB::table('settings')->where('group', 'menu')->get();

    expect($settings)->toHaveCount(3);
});
