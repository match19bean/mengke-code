<?php

use App\Http\Middleware\AppDemoOnly;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PurchasedCheckMiddleware;
use App\Http\Middleware\StoreIntendedUrlMiddleware;
use App\Http\Middleware\VerifyCsrfToken as AppVerifyCsrfToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpFoundation\Response;

// ← 預設別名

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware
            ->statefulApi()
            ->web(
                append: [
                    HandleInertiaRequests::class,
                    AddLinkHeadersForPreloadedAssets::class,
                    StoreIntendedUrlMiddleware::class,
//                    CspMiddleware::class,
                ],
                replace: [
                    ValidateCsrfToken::class => AppVerifyCsrfToken::class,
                ]
            )->alias([
                'app-demo'                  => AppDemoOnly::class,
                'purchased'                 => PurchasedCheckMiddleware::class,
                'widget-cors'               => \App\Http\Middleware\MerchantCors::class,
                'widget-token'              => \App\Http\Middleware\ValidateMerchantToken::class,
                'widget-read-scope'         => \App\Http\Middleware\EnsureWidgetReadScope::class,
                'widget-server-token-scope' => \App\Http\Middleware\EnsureServerWriteScope::class,
                'widget-api-log'            => \App\Http\Middleware\LogMerchantApiCall::class,
                'widget-quota'              => \App\Http\Middleware\CheckMerchantApiQuota::class,
            ])
            ->trustProxies(
                at: '*',
                headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
            )
            ->validateCsrfTokens(except: [
                'logout',
                'api/v1/app/login',
                'api/v1/app/logout',
                'api/v1/epub-reader/*',
                'api/widget/v1/*',
            ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //sentry
        if (app()->bound('env') && app()->isProduction()) {
            Integration::handles($exceptions);
        }

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if (
                !config('app.debug') &&
                Str::doesntContain($request->url(), ['admin', 'api', 'member-panel']) &&
                in_array($response->getStatusCode(), [401, 402, 403, 404, 429, 500, 503])
            ) {
                return Inertia::render('Error', ['status' => $response->getStatusCode()])
                    ->toResponse($request)
                    ->setStatusCode($response->getStatusCode());
            } elseif ($response->getStatusCode() === 419) {
                return back()->with([
                    'message' => 'The page expired, please try again.',
                ]);
            }

            return $response;
        });
    })->create();
