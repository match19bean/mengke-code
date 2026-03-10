<?php

use Illuminate\Support\Arr;

it('has redis-long-running queue connection backed by a configured redis connection', function () {
    $queueConnections = config('queue.connections');
    expect($queueConnections)->toBeArray();
    expect($queueConnections)->toHaveKey('redis-long-running');

    $queueConnection = $queueConnections['redis-long-running'];
    expect(Arr::get($queueConnection, 'driver'))->toBe('redis');
    expect(Arr::get($queueConnection, 'queue'))->toBe('long-running-queue');

    $redisConnectionName = Arr::get($queueConnection, 'connection');
    expect($redisConnectionName)->not->toBeNull();
    expect($redisConnectionName)->toBeString();

    $redisConnections = config('database.redis');
    expect($redisConnections)->toBeArray();
    expect($redisConnections)->toHaveKey($redisConnectionName);
});
