<?php

use App\Enums\PointTypeEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\Points\Pages\CreatePoint;
use App\Filament\Resources\Points\Pages\EditPoint;
use App\Models\Point;
use App\Models\User;
use App\Services\Points\PointService;
use Spatie\Permission\Models\Role;

function resolveAdminUser(): User
{
    $admin = User::query()->where('email', 'admin@aitehub.test')->first();

    if ($admin === null) {
        $admin = User::factory()->create([
            'email'             => 'admin@aitehub.test',
            'email_verified_at' => now(),
        ]);
    }

    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    $admin->assignRole(RolesEnum::SUPER_ADMIN);

    return $admin;
}

it('兌換點數不足時阻擋建立並提示', function () {
    $admin = resolveAdminUser();

    $member = User::factory()->create(['buy_points' => 0, 'gift_points' => 0]);
    $initialCount = Point::count();

    $this->actingAs($admin)
        ->livewire(CreatePoint::class)
        ->fillForm([
            'type'    => PointTypeEnum::REDEEM,
            'user_id' => $member->id,
            'points'  => 50,
            'notes'   => '兌換測試',
        ])
        ->call('create')
        ->assertHasFormErrors(['points']);

    expect(Point::count())->toBe($initialCount);
});

it('管理員可建立贈點紀錄', function () {
    $admin = resolveAdminUser();

    $member = User::factory()->create(['gift_points' => 0]);
    $initialCount = Point::count();

    $this->actingAs($admin)
        ->livewire(CreatePoint::class)
        ->fillForm([
            'type'    => PointTypeEnum::GIFT,
            'user_id' => $member->id,
            'points'  => 30,
            'notes'   => '後台贈點',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Point::count())->toBe($initialCount + 1);
});

it('管理員可建立兌換紀錄且點數充足時成功', function () {
    $admin = resolveAdminUser();

    $member = User::factory()->create(['buy_points' => 0, 'gift_points' => 0]);
    (new PointService($member, $member))->add(100, PointTypeEnum::BUY);
    $initialCount = Point::count();

    $this->actingAs($admin)
        ->livewire(CreatePoint::class)
        ->fillForm([
            'type'    => PointTypeEnum::REDEEM,
            'user_id' => $member->id,
            'points'  => 40,
            'notes'   => '點數兌換',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Point::count())->toBe($initialCount + 1)
        ->and(Point::where('type', PointTypeEnum::REDEEM)->count())->toBe(1);
});

it('管理員可編輯點數紀錄備註', function () {
    $admin = resolveAdminUser();

    $member = User::factory()->create();
    $point = $member->points()->create([
        'points'     => 20,
        'type'       => PointTypeEnum::GIFT,
        'user_id'    => $member->id,
        'notes'      => '原始備註',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->livewire(EditPoint::class, ['record' => $point->id])
        ->fillForm([
            'notes' => '更新後備註',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($point->refresh()->notes)->toBe('更新後備註');
});

it('建立贈點與兌換後列表顯示會員點數正確', function () {
    $admin = resolveAdminUser();

    $member = User::factory()->create(['buy_points' => 100, 'gift_points' => 0]);

    $this->actingAs($admin)
        ->livewire(CreatePoint::class)
        ->fillForm([
            'type'    => PointTypeEnum::GIFT,
            'user_id' => $member->id,
            'points'  => 30,
            'notes'   => '贈點',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->actingAs($admin)
        ->livewire(CreatePoint::class)
        ->fillForm([
            'type'    => PointTypeEnum::REDEEM,
            'user_id' => $member->id,
            'points'  => 20,
            'notes'   => '兌換',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $member->refresh();
    expect($member->only(['buy_points', 'gift_points']))
        ->toMatchArray(['buy_points' => 0, 'gift_points' => 10]);

    $this->actingAs($admin)
        ->livewire(\App\Filament\Resources\Users\Pages\ListUsers::class)
        ->set('tableSearch', $member->email)
        ->assertSee($member->email)
        ->assertSee((string) $member->buy_points)
        ->assertSee((string) $member->gift_points);
});
