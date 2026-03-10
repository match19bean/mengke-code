<?php

use App\Models\User;

it('redirects unauthenticated users to login', function () {
    $this->get(route('widget.demo'))
        ->assertRedirect(route('login'));
});

it('renders widget demo page for authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('widget.demo'))
        ->assertOk()
        ->assertSee('Recommendation Demo')
        ->assertSee('/widget/v1/loader.js')
        ->assertSee('直接呼叫 API')
        ->assertSee('套用測試預設')
        ->assertSee('顯示範例程式')
        ->assertSee('文字搜尋推薦')
        ->assertSee('搜尋文字');
});
