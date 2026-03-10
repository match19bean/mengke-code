<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

it('forces generated urls to match the current secure host', function () {
    $originalRequest = app('request');

    $request = Request::create('https://unlocking.test/admin', 'GET');

    app()->instance('request', $request);
    URL::setRequest($request);
    URL::useOrigin(null);
    URL::useAssetOrigin(null);
    URL::forceScheme(null);

    $provider = new AppServiceProvider(app());

    (Closure::bind(function () {
        $this->configureSecureUrls();
    }, $provider, $provider))();

    expect(url()->to('/'))->toBe('https://unlocking.test');
    expect(asset('js/app.js'))->toStartWith('https://unlocking.test/');

    URL::useOrigin(null);
    URL::useAssetOrigin(null);
    URL::forceScheme(null);
    app()->instance('request', $originalRequest);
    URL::setRequest($originalRequest);
});
