<?php

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Company::query()->updateOrCreate(
        ['slug' => 'aitehub'],
        ['name' => 'Aitehub', 'active' => true],
    );

    Company::query()->updateOrCreate(
        ['slug' => 'jenny-lei'],
        ['name' => 'Jenny Lei', 'active' => true],
    );

    Company::query()->updateOrCreate(
        ['slug' => 'yunwu'],
        ['name' => 'Yunwu', 'active' => true],
    );
});

it('renders jenny landing page without fontawesome assets', function () {
    $this
        ->get('http://jenny-clinic.test/')
        ->assertSuccessful()
        ->assertDontSee('vendor/fontawesome', false)
        ->assertDontSee('class="fa ', false)
        ->assertSee('<svg', false);
});

it('renders yunwu landing page without fontawesome assets', function () {
    $this
        ->get('http://yunwu.test/')
        ->assertSuccessful()
        ->assertDontSee('vendor/fontawesome', false)
        ->assertDontSee('class="fa ', false)
        ->assertSee('<svg', false);
});
