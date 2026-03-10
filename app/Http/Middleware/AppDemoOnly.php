<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AppDemoOnly
{
    private const LOGIN_ROUTE_NAMES = [
        'platform.app.login',
        'platform.app.login.store',
    ];

    private const ALLOWED_ROUTE_NAMES = [
        'platform.app.index',
        'platform.app.login',
        'platform.app.login.store',
        'platform.app.logout',
        'platform.app.bookshelf',
        'platform.app.reader',
        'platform.app.fallback',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): HttpResponse
    {
        $request->attributes->set('app_demo', true);

        $routeName = $request->route()?->getName();

        if (! $routeName) {
            return $next($request);
        }

        if (! $request->user()) {
            if (in_array($routeName, self::LOGIN_ROUTE_NAMES, true)) {
                if (! $request->session()->has('url.intended')) {
                    $request->session()->put(
                        'url.intended',
                        route('platform.app.bookshelf', absolute: false)
                    );
                }

                return $next($request);
            }

            return redirect()->guest(route('platform.app.login'));
        }

        if (in_array($routeName, self::LOGIN_ROUTE_NAMES, true)) {
            return redirect()->route('platform.app.bookshelf');
        }

        if (! in_array($routeName, self::ALLOWED_ROUTE_NAMES, true)) {
            return redirect()->route('platform.app.bookshelf');
        }

        return $next($request);
    }
}
