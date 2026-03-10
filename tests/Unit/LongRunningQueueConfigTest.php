<?php

it('uses a retry_after value greater than horizon long-running timeout', function (): void {
    $retryAfter = (int) config('queue.connections.redis-long-running.retry_after');
    $productionTimeout = (int) data_get(config('horizon.environments.production'), 'supervisor-long-running.timeout', 0);
    $localTimeout = (int) data_get(config('horizon.environments.local'), 'supervisor-long-running.timeout', 0);

    expect($retryAfter)->toBeGreaterThan($productionTimeout)
        ->and($retryAfter)->toBeGreaterThan($localTimeout);
});
