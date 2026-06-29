<?php

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

function makeNotifyAdmin(): User
{
    $admin = User::factory()->create(['email_verified_at' => now()]);
    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    $admin->assignRole(RolesEnum::SUPER_ADMIN);

    return $admin;
}

it('admin 可呼叫測試寄信 API', function () {
    Mail::fake();
    Sanctum::actingAs(makeNotifyAdmin());

    $this->postJson('/api/test/mail', [
        'email'   => 'demo@aitehub.com',
        'subject' => '測試主旨',
        'message' => '<p>測試內容</p>',
    ])
        ->assertOk()
        ->assertJsonPath('message', 'success')
        ->assertJsonPath('data.email', 'demo@aitehub.com');
});

it('admin 可呼叫測試簡訊 API', function () {
    Http::fake(['*' => Http::response("msgid=#123\nstatuscode=1\nAccountPoint=100\nsmsPoint=1", 200)]);
    Sanctum::actingAs(makeNotifyAdmin());

    $this->postJson('/api/test/sms', [
        'phone'   => '0912345678',
        'message' => '測試簡訊',
    ])->assertOk();
});

it('非 admin 呼叫測試寄信 API 回 403', function () {
    Mail::fake();
    Sanctum::actingAs(User::factory()->create(['email_verified_at' => now()]));

    $this->postJson('/api/test/mail', [
        'email'   => 'demo@aitehub.com',
        'subject' => '測試主旨',
        'message' => '內容',
    ])->assertForbidden();

    Mail::assertNothingSent();
});

it('非 admin 呼叫測試簡訊 API 回 403', function () {
    Sanctum::actingAs(User::factory()->create(['email_verified_at' => now()]));

    $this->postJson('/api/test/sms', [
        'phone'   => '0912345678',
        'message' => '測試簡訊',
    ])->assertForbidden();
});

it('參數錯誤時回 422（APILib ErrorReturn 格式）', function () {
    Sanctum::actingAs(makeNotifyAdmin());

    $this->postJson('/api/test/sms', ['phone' => 'bad', 'message' => ''])
        ->assertStatus(422)
        ->assertJsonPath('source', 'Test SMS');
});
