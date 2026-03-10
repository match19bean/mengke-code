<?php

use App\Enums\EventTypeEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Models\Company;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate(RolesEnum::SUPER_ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::ADMIN->value, 'web');
    Role::findOrCreate(RolesEnum::EDITOR->value, 'web');

    collect([
        'ViewAny:Event',
        'View:Event',
        'Create:Event',
        'Update:Event',
    ])->each(fn (string $permissionName): Permission => Permission::findOrCreate($permissionName, 'web'));

    $platformCompany = Company::query()->where('slug', 'platform')->first()
        ?? Company::query()->where('slug', 'unlocking')->first()
        ?? Company::query()->where('slug', 'aitehub')->first()
        ?? Company::query()->first()
        ?? Company::factory()->create(['slug' => 'unlocking']);

    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first()
        ?? User::factory()->create([
            'email'             => 'admin@aitehub.test',
            'company_id'        => $platformCompany->id,
            'email_verified_at' => now(),
        ]);
    $this->superAdmin->assignRole(RolesEnum::SUPER_ADMIN);
    $this->superAdmin->givePermissionTo(['ViewAny:Event', 'View:Event', 'Create:Event', 'Update:Event']);

    $this->manager = User::query()->where('email', 'manager@platform.test')->first()
        ?? User::factory()->create([
            'email'             => 'manager@platform.test',
            'company_id'        => $platformCompany->id,
            'email_verified_at' => now(),
        ]);
    $this->manager->assignRole(RolesEnum::ADMIN);
    $this->manager->givePermissionTo(['ViewAny:Event', 'View:Event', 'Create:Event', 'Update:Event']);

    $this->editor = User::query()->where('email', 'editor@platform.test')->first()
        ?? User::factory()->create([
            'email'             => 'editor@platform.test',
            'company_id'        => $platformCompany->id,
            'email_verified_at' => now(),
        ]);
    $this->editor->assignRole(RolesEnum::EDITOR);
});

it('can render page acting as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(EventResource::getUrl('index'))
        ->assertSuccessful();
});

it('can not render page acting as editor', function () {
    $this
        ->actingAs($this->editor)
        ->get(EventResource::getUrl('index'))
        ->assertForbidden();
});

it('can list acting as manager', function () {
    $items = \App\Models\Event::factory()->count(2)->create();
    $this->actingAs($this->manager)
        ->livewire(ListEvents::class)
        ->assertCanSeeTableRecords($items);
});

it('can render create page acting as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(EventResource::getUrl('create'))
        ->assertSuccessful();
});

it('can render create page acting as editor', function () {
    $this
        ->actingAs($this->editor)
        ->get(EventResource::getUrl('create'))
        ->assertForbidden();
});

it('can create acting as manager', function () {
    $newData = \App\Models\Event::factory()
        ->create();

    $this->actingAs($this->manager)
        ->livewire(CreateEvent::class)
        ->fillForm([
            'title'           => $newData->title,
            'type'            => $newData->type->value,
            'start_date'      => $newData->start_date,
            'discount_amount' => $newData->discount_amount,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(\App\Models\Event::class, [
        'title'           => $newData->title,
        'type'            => $newData->type->value,
        'start_date'      => $newData->start_date,
        'discount_amount' => $newData->discount_amount,
    ]);
});

it('can render edit page acting as manager', function () {
    $this
        ->actingAs($this->manager)
        ->get(
            EventResource::getUrl('edit', [
                'record' => \App\Models\Event::factory()->create(),
            ])
        )->assertSuccessful();
});

it('can render edit page acting as editor', function () {
    $this
        ->actingAs($this->editor)
        ->get(
            EventResource::getUrl('edit', [
                'record' => \App\Models\Event::factory()->create(),
            ])
        )->assertForbidden();
});

it('manager can create percent off event with rebate fields', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateEvent::class)
        ->fillForm([
            'title'                 => '滿額折抵測試',
            'type'                  => EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value,
            'start_date'            => now()->toDateTimeString(),
            'rebate_trigger_amount' => 1500,
            'rebate_get_amount'     => 20,
            'active'                => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(\App\Models\Event::class, [
        'title'                 => '滿額折抵測試',
        'type'                  => EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value,
        'rebate_trigger_amount' => 1500,
        'rebate_get_amount'     => 20,
    ]);
});

it('manager can edit percent off event rebate settings', function () {
    $event = \App\Models\Event::factory()->create([
        'type'                  => EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY,
        'start_date'            => now()->toDateTimeString(),
        'rebate_trigger_amount' => 1200,
        'rebate_get_amount'     => 15,
    ]);

    $newTrigger = 2000;
    $newRebate = 30;

    $this->actingAs($this->manager)
        ->livewire(EditEvent::class, ['record' => $event->getRouteKey()])
        ->fillForm([
            'rebate_trigger_amount' => $newTrigger,
            'rebate_get_amount'     => $newRebate,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $event->refresh();
    expect($event->rebate_trigger_amount)->toBe($newTrigger)
        ->and($event->rebate_get_amount)->toBe($newRebate);
});

test('manager & editor can not delete', function () {
    $model = \App\Models\Event::factory()->create();

    $this->actingAs($this->manager)
        ->livewire(EditEvent::class, [
            'record' => $model->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);
});

test('create event form toggles fields by type', function () {
    $this->actingAs($this->manager);

    $component = $this->livewire(CreateEvent::class);

    $component
        ->set('data.type', EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE->value)
        ->assertFormFieldVisible('discount_amount')
        ->assertFormFieldHidden('rebate_trigger_amount')
        ->assertFormFieldHidden('rebate_get_amount')
        ->assertFormFieldHidden('gift_trigger_amount')
        ->assertFormFieldHidden('gift_trigger_quantity')
        ->assertFormFieldHidden('product_id')
        ->assertFormFieldHidden('repeatable');

    $component
        ->set('data.type', EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value)
        ->assertFormFieldHidden('discount_amount')
        ->assertFormFieldVisible('rebate_trigger_amount')
        ->assertFormFieldVisible('rebate_get_amount')
        ->assertFormFieldHidden('gift_trigger_amount')
        ->assertFormFieldHidden('gift_trigger_quantity')
        ->assertFormFieldHidden('product_id')
        ->assertFormFieldHidden('repeatable');

    $component
        ->set('data.type', EventTypeEnum::BUY_A_GET_B_FREE->value)
        ->assertFormFieldHidden('discount_amount')
        ->assertFormFieldHidden('rebate_trigger_amount')
        ->assertFormFieldHidden('rebate_get_amount')
        ->assertFormFieldVisible('gift_trigger_amount')
        ->assertFormFieldVisible('gift_trigger_quantity')
        ->assertFormFieldVisible('product_id')
        ->assertFormFieldVisible('repeatable');
});

test('edit event form toggles fields by type', function () {
    $this->actingAs($this->manager);

    $product = Product::factory()->create();

    $discountEvent = \App\Models\Event::factory()->create([
        'type'            => EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE,
        'discount_amount' => 10,
        'start_date'      => now()->toDateTimeString(),
    ]);

    $rebateEvent = \App\Models\Event::factory()->create([
        'type'                  => EventTypeEnum::CLAIM_X_REBATE_FOR_EVERY_Y,
        'start_date'            => now()->toDateTimeString(),
        'rebate_trigger_amount' => 500,
        'rebate_get_amount'     => 50,
        'repeatable'            => true,
    ]);

    $giftEvent = \App\Models\Event::factory()->create([
        'type'                  => EventTypeEnum::BUY_A_GET_B_FREE,
        'start_date'            => now()->toDateTimeString(),
        'gift_trigger_amount'   => 100,
        'gift_trigger_quantity' => 1,
        'product_id'            => $product->id,
        'repeatable'            => true,
    ]);

    $this->livewire(EditEvent::class, ['record' => $discountEvent->getRouteKey()])
        ->assertFormFieldVisible('discount_amount')
        ->assertFormFieldHidden('rebate_trigger_amount')
        ->assertFormFieldHidden('rebate_get_amount')
        ->assertFormFieldHidden('gift_trigger_amount')
        ->assertFormFieldHidden('gift_trigger_quantity')
        ->assertFormFieldHidden('product_id')
        ->assertFormFieldHidden('repeatable');

    $this->livewire(EditEvent::class, ['record' => $rebateEvent->getRouteKey()])
        ->assertFormFieldHidden('discount_amount')
        ->assertFormFieldVisible('rebate_trigger_amount')
        ->assertFormFieldVisible('rebate_get_amount')
        ->assertFormFieldHidden('gift_trigger_amount')
        ->assertFormFieldHidden('gift_trigger_quantity')
        ->assertFormFieldHidden('product_id')
        ->assertFormFieldVisible('repeatable');

    $this->livewire(EditEvent::class, ['record' => $giftEvent->getRouteKey()])
        ->assertFormFieldHidden('discount_amount')
        ->assertFormFieldHidden('rebate_trigger_amount')
        ->assertFormFieldHidden('rebate_get_amount')
        ->assertFormFieldVisible('gift_trigger_amount')
        ->assertFormFieldVisible('gift_trigger_quantity')
        ->assertFormFieldVisible('product_id')
        ->assertFormFieldVisible('repeatable');
});
