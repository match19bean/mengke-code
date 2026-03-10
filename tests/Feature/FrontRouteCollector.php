<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * 彙整需檢查的前台路由清單。
 */
final class FrontRouteCollector
{
    /**
     * 從路由表過濾出符合條件的前台路徑。
     *
     * @return array<int, array{name:string, uri:string, parameters:array<int, string>, requires_auth:bool}>
     */
    public static function collect(): array
    {
        /** @var \Illuminate\Support\Collection<int, IlluminateRoute> $routes */
        $routes = collect(Route::getRoutes());

        return $routes
            ->filter(function (IlluminateRoute $route): bool {
                $name = (string) $route->getName();
                if ($name === '' || ! Str::startsWith($name, 'platform.')) {
                    return false;
                }

                if (in_array($name, self::skip(), true)) {
                    return false;
                }

                $methods = $route->methods();

                return in_array('GET', $methods, true) || in_array('HEAD', $methods, true);
            })
            ->map(function (IlluminateRoute $route): array {
                $name = (string) $route->getName();
                $requiresAuth = collect($route->gatherMiddleware())->contains(function ($middleware) {
                    return Str::startsWith($middleware, 'auth');
                });

                return [
                    'name'          => $name,
                    'uri'           => $route->uri(),
                    'parameters'    => $route->parameterNames(),
                    'requires_auth' => $requiresAuth,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * 回傳不需測試的特殊路由名稱。
     *
     * @return array<int, string>
     */
    private static function skip(): array
    {
        return [
            'platform.shop.cart',
            'platform.shop.checkout',
            'platform.shop.checkout.test',
            'platform.sections.show',
            'platform.serials.show',
            'platform.sections.showUnit',
            'platform.serials.showUnit',
            'platform.courses.show',
            'platform.audios.show',
        ];
    }
}
