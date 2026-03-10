<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('uses ulid morph columns for shetabit visits', function (): void {
    $tableName = config('visitor.table_name', 'shetabit_visits');

    expect(Schema::hasTable($tableName))->toBeTrue();

    $connection = DB::connection();
    $driver = $connection->getDriverName();

    if (in_array($driver, ['mysql', 'mariadb'], true)) {
        $columns = collect(DB::select("SHOW COLUMNS FROM `{$tableName}` WHERE Field IN ('visitable_id', 'visitor_id')"))
            ->mapWithKeys(fn (object $column): array => [$column->Field => $column->Type]);

        expect($columns['visitable_id'] ?? null)->toBe('char(26)')
            ->and($columns['visitor_id'] ?? null)->toBe('char(26)');
    } else {
        $columns = collect($connection->select("PRAGMA table_info('{$tableName}')"))
            ->mapWithKeys(fn (object $column): array => [$column->name => $column->type]);

        expect($columns)->toHaveKeys(['visitable_id', 'visitor_id']);
    }

    $user = User::factory()->create();
    $product = Product::factory()->create();

    $request = Request::create('/test-visit', 'GET');
    $request->setUserResolver(fn () => $user);

    app()->instance('request', $request);
    app()->forgetInstance('shetabit-visitor');

    app('shetabit-visitor')
        ->setVisitor($user)
        ->visit($product);

    $visit = DB::table($tableName)->orderByDesc('id')->first();

    expect($visit)->not->toBeNull()
        ->and($visit->visitable_id)->toBe($product->getKey())
        ->and($visit->visitable_type)->toBe($product->getMorphClass())
        ->and($visit->visitor_id)->toBe($user->getKey())
        ->and($visit->visitor_type)->toBe($user->getMorphClass());
});

it('uses real ip from tool service when logging visits', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $request = Request::create('/test-visit', 'GET', server: [
        'HTTP_CF_CONNECTING_IP' => '203.0.113.10',
        'REMOTE_ADDR'           => '10.0.0.1',
    ]);
    $request->setUserResolver(fn () => $user);

    app()->instance('request', $request);
    app()->forgetInstance('shetabit-visitor');

    $product->createVisitLog($user);

    $tableName = config('visitor.table_name', 'shetabit_visits');
    $visit = DB::table($tableName)->orderByDesc('id')->first();

    expect($visit)->not->toBeNull()
        ->and($visit->ip)->toBe('203.0.113.10');
});
