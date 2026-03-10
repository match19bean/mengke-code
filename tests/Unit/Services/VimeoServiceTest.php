<?php

use App\Services\Vimeo\VimeoService;
use Illuminate\Support\Facades\Log;
use Vimeo\Laravel\Facades\Vimeo;
use Vimeo\Vimeo as VimeoClient;

it('getVideoInfo 遇到 404 時不會記錄 alert', function () {
    $client = \Mockery::mock(VimeoClient::class);

    Vimeo::shouldReceive('connection')
        ->once()
        ->andReturn($client);

    Vimeo::shouldReceive('request')
        ->once()
        ->with('/videos/1129806110', [], 'GET')
        ->andReturn([
            'status' => 404,
            'body'   => ['error' => "The requested video couldn't be found."],
        ]);

    Log::shouldReceive('alert')->never();

    $service = new VimeoService();
    $response = $service->getVideoInfo('1129806110');

    expect($response['status'])->toBe(404);
});
