<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * 根據路由名稱與情境決定預期狀態碼。
 */
final class FrontRouteExpectations
{
    /**
     * @var array<string, array<string, array<int, int>>>
     */
    private const OVERRIDES = [
        'platform.shop.cart' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [200],
            'auth_with'   => [200],
        ],
        'platform.shop.checkout' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [302],
            'auth_with'   => [200, 302],
        ],
        'platform.shop.checkout.test' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [302],
            'auth_with'   => [200, 302],
        ],
        'platform.courses.class' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [200],
            'auth_with'   => [200],
        ],
        'platform.courses.upload' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [200],
            'auth_with'   => [200],
        ],
        'platform.shop.checkout.clear' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [200],
            'auth_with'   => [200],
        ],
        'platform.shop.checkout.refresh' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [200],
            'auth_with'   => [200],
        ],
        'platform.courses.vimeo-folders' => [
            'guest_empty' => [302],
            'guest_with'  => [302],
            'auth_empty'  => [200],
            'auth_with'   => [200],
        ],
        'platform.ebook.internal.get-location' => [
            'guest_empty' => [403],
            'guest_with'  => [403],
            'auth_empty'  => [403],
            'auth_with'   => [403],
        ],
    ];

    /**
     * @var array<string, array<int, int>>
     */
    private const DEFAULTS = [
        'guest_empty' => [200, 302],
        'guest_with'  => [200, 302],
        'auth_empty'  => [200, 302],
        'auth_with'   => [200, 302],
    ];

    /**
     * 取得指定情境的預期狀態碼，若未定義則回傳預設值。
     *
     * @return array<int, int>
     */
    public static function for(string $routeName, string $scenarioKey, bool $requiresAuth): array
    {
        if (isset(self::OVERRIDES[$routeName][$scenarioKey])) {
            return self::OVERRIDES[$routeName][$scenarioKey];
        }

        if ($requiresAuth && Str::startsWith($scenarioKey, 'guest')) {
            return [302];
        }

        return self::DEFAULTS[$scenarioKey];
    }

    /**
     * 針對個別路徑取得覆寫的預期狀態碼。
     *
     * @return array<int, int>
     */
    public static function specific(string $routeName, string $scenarioKey): array
    {
        return Arr::get(self::OVERRIDES, "{$routeName}.{$scenarioKey}", self::DEFAULTS[$scenarioKey]);
    }

    public static function hasExplicitScenario(string $routeName, string $scenarioKey): bool
    {
        return isset(self::OVERRIDES[$routeName][$scenarioKey]);
    }
}
