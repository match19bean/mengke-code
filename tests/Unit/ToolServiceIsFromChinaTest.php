<?php

use App\Services\ToolService;
use Illuminate\Http\Request;

it('透過 cf-ipcountry 標頭辨識中國來源', function () {
    $request = Request::create('/');
    $request->headers->set('cf-ipcountry', 'CN');

    expect(ToolService::isFromChina($request))->toBeTrue();
});

it('支援其他標頭辨識中國來源', function () {
    $request = Request::create('/');
    $request->headers->set('cloudfront-viewer-country', 'cn');

    expect(ToolService::isFromChina($request))->toBeTrue();
});

it('非中國來源時回傳 false', function () {
    $request = Request::create('/');
    $request->headers->set('cf-connecting-ip', '203.0.113.10');
    $request->headers->set('cf-ipcountry', 'US');

    expect(ToolService::isFromChina($request))->toBeFalse();
});
