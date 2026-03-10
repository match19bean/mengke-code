<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

final class FrontRouteStatusSupport
{
    /**
     * @return list<array{0: array{key:string, authenticated:bool, cart:bool}}>
     */
    public static function scenarios(): array
    {
        return [
            'guest_empty' => [['key' => 'guest_empty', 'authenticated' => false, 'cart' => false]],
            'guest_with'  => [['key' => 'guest_with', 'authenticated' => false, 'cart' => true]],
            'auth_empty'  => [['key' => 'auth_empty', 'authenticated' => true, 'cart' => false]],
            'auth_with'   => [['key' => 'auth_with', 'authenticated' => true, 'cart' => true]],
        ];
    }

    /**
     * @return list<array{0: array{key:string, authenticated:bool, cart:bool}}>
     */
    public static function guestScenarios(): array
    {
        return [
            self::scenarios()['guest_empty'],
            self::scenarios()['guest_with'],
        ];
    }

    /**
     * @return list<array{0: array{key:string, authenticated:bool, cart:bool}}>
     */
    public static function authScenarios(): array
    {
        return [
            self::scenarios()['auth_empty'],
            self::scenarios()['auth_with'],
        ];
    }

    /**
     * @return list<array{0: array{key:string, authenticated:bool, cart:bool}}>
     */
    public static function guestStatusScenarios(): array
    {
        return [
            self::scenarios()['guest_empty'],
        ];
    }

    /**
     * @return list<array{0: array{key:string, authenticated:bool, cart:bool}}>
     */
    public static function authStatusScenarios(): array
    {
        return [
            self::scenarios()['auth_empty'],
        ];
    }

    public static function fixtures(): FrontFixtures
    {
        if (! app()->bound(FrontFixtures::class)) {
            config()->set('project.report_disk', 'public');
            app()->instance(FrontFixtures::class, FrontFixtures::create());
        }

        return app(FrontFixtures::class);
    }

    /**
     * @param  array{key:string, authenticated:bool, cart:bool}  $scenario
     */
    public static function applyScenario(array $scenario, FrontFixtures $fixtures): void
    {
        Auth::logout();
        Session::flush();
        Session::start();

        \Cart::session(Session::getId())->clear();

        if ($scenario['authenticated']) {
            test()->actingAs($fixtures->member);
            \Cart::session(Auth::id())->clear();
            app('checkout')->session(Auth::id())->clear();
        }

        if ($scenario['cart']) {
            $fixtures->seedCartItems($scenario['authenticated']);
        }
    }

    /**
     * @return list<array{name:string, parameters:array<int, string>, requires_auth:bool}>
     */
    public static function collectRoutes(): array
    {
        return FrontRouteCollector::collect();
    }
}
