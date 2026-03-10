<?php

use App\Jobs\FetchVimeoProcessStatus;
use App\Models\Video;
use App\Services\Vimeo\VimeoService;
use Illuminate\Support\Facades\Log;

it('404 影片會標記為 not_found 並停止輪詢', function () {
    $notFoundVideo = createVideoForFetchVimeoProcessStatusTest([
        'vimeo_id' => 'vimeo-404-video',
    ]);

    createVideoForFetchVimeoProcessStatusTest([
        'vimeo_id'         => 'vimeo-already-not-found',
        'transcode_status' => 'not_found',
    ]);

    $vimeoService = \Mockery::mock(VimeoService::class);
    $vimeoService->shouldReceive('getVideoInfo')
        ->once()
        ->with('vimeo-404-video')
        ->andReturn([
            'status' => 404,
            'body'   => ['error' => "The requested video couldn't be found."],
        ]);

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(function (string $message, array $context) use ($notFoundVideo): bool {
            return $message === '[FetchVimeoProcessStatus] Vimeo 影片不存在，停止輪詢'
                && $context['video_id'] === $notFoundVideo->id
                && $context['vimeo_id'] === 'vimeo-404-video'
                && $context['status'] === 404;
        });

    (new FetchVimeoProcessStatus())->handle($vimeoService);

    expect($notFoundVideo->fresh()->transcode_status)->toBe('not_found');
});

it('影片可用時會更新為已完成狀態', function () {
    $video = createVideoForFetchVimeoProcessStatusTest([
        'vimeo_id' => 'vimeo-available-video',
    ]);

    $vimeoService = \Mockery::mock(VimeoService::class);
    $vimeoService->shouldReceive('getVideoInfo')
        ->once()
        ->with('vimeo-available-video')
        ->andReturn([
            'status' => 200,
            'body'   => [
                'status'   => 'available',
                'duration' => 321,
                'files'    => [
                    ['size' => 123456],
                ],
                'pictures' => [
                    'sizes' => [
                        ['link' => 'https://example.com/thumbnail.jpg'],
                    ],
                ],
                'transcode' => [
                    'status' => 'complete',
                ],
            ],
        ]);

    Log::shouldReceive('warning')->never();

    (new FetchVimeoProcessStatus())->handle($vimeoService);

    $video->refresh();

    expect($video->status)->toBe(1)
        ->and($video->duration)->toBe(321)
        ->and($video->size)->toBe(123456)
        ->and($video->thumbnail_url)->toBe('https://example.com/thumbnail.jpg')
        ->and($video->transcode_status)->toBe('complete');
});

function createVideoForFetchVimeoProcessStatusTest(array $overrides = []): Video
{
    return Video::query()->forceCreate(array_merge([
        'vimeo_id'         => 'vimeo-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10)),
        'title'            => '測試影片',
        'status'           => 0,
        'transcode_status' => 'in_progress',
        'created_by'       => 1,
        'company_id'       => 1,
    ], $overrides));
}
