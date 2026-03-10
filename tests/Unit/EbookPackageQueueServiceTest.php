<?php

use CptwAndYunwu\EpubReader\Jobs\UpdateEbookFileAndCacheJob;
use CptwAndYunwu\EpubReader\Services\EbookPackageQueueService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\Unit\QueueTestEbookable;

it('dispatches job when cache lock is acquired', function () {
    Queue::fake();
    Cache::shouldReceive('add')->once()->andReturn(true);

    $ebookable = new QueueTestEbookable(10);
    $service = new EbookPackageQueueService();

    $service->dispatchIfMissing($ebookable);

    Queue::assertPushed(UpdateEbookFileAndCacheJob::class, function (UpdateEbookFileAndCacheJob $job) use ($ebookable): bool {
        return $job->ebookableId === (string) $ebookable->getEbookId();
    });
});

it('skips dispatch when cache lock exists', function () {
    Queue::fake();
    Cache::shouldReceive('add')->once()->andReturn(false);

    $ebookable = new QueueTestEbookable(11);
    $service = new EbookPackageQueueService();

    $service->dispatchIfMissing($ebookable);

    Queue::assertNothingPushed();
});

it('respects queue connection and name', function () {
    Queue::fake();
    Cache::shouldReceive('add')->once()->andReturn(true);
    config([
        'epub-reader.queue.connection' => 'redis',
        'epub-reader.queue.name'       => 'custom-queue',
    ]);

    $ebookable = new QueueTestEbookable(12);
    $service = new EbookPackageQueueService();

    $service->dispatchIfMissing($ebookable);

    Queue::assertPushed(UpdateEbookFileAndCacheJob::class, function (UpdateEbookFileAndCacheJob $job): bool {
        return $job->queue === 'custom-queue' && $job->connection === 'redis';
    });
});

it('skips dispatch when eisbn is blank', function () {
    Queue::fake();
    Cache::shouldReceive('add')->never();

    $ebookable = new QueueTestEbookable(13, '   ');
    $service = new EbookPackageQueueService();

    $service->dispatchIfMissing($ebookable);

    Queue::assertNothingPushed();
});
