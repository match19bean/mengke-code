<?php

declare(strict_types=1);

namespace {

    use Illuminate\Testing\TestResponse;
    use Tests\Feature\FrontRouteExpectations;
    use Tests\Feature\FrontRouteStatusSupport;

    it('validates guest route status matrix and cart-sensitive routes', function (): void {
        $fixtures = FrontRouteStatusSupport::fixtures();
        $routes = FrontRouteStatusSupport::collectRoutes();
        $guestRoutes = array_filter(
            $routes,
            fn (array $routeData): bool => ! $routeData['requires_auth']
                || FrontRouteExpectations::hasExplicitScenario($routeData['name'], 'guest_empty')
        );
        $authRoutes = array_values(array_filter(
            $routes,
            fn (array $routeData): bool => $routeData['requires_auth']
        ));

        foreach (FrontRouteStatusSupport::guestStatusScenarios() as [$scenario]) {
            FrontRouteStatusSupport::applyScenario($scenario, $fixtures);

            foreach ($guestRoutes as $routeData) {
                $params = $fixtures->resolveRouteParameters($routeData['name'], $routeData['parameters']);
                if ($routeData['name'] === 'platform.order.create.thanks') {
                    $params['orderNumber'] = $fixtures->orderNumber;
                }

                $response = $this->get(route($routeData['name'], $params));
                $response = TestResponse::fromBaseResponse($response);

                $expectedStatuses = FrontRouteExpectations::for($routeData['name'], $scenario['key'], $routeData['requires_auth']);
                expect($response->getStatusCode())->toBeIn(
                    $expectedStatuses,
                    "Route {$routeData['name']} returned {$response->getStatusCode()} in scenario {$scenario['key']}"
                );
            }

            foreach (array_slice($authRoutes, 0, 8) as $routeData) {
                $params = $fixtures->resolveRouteParameters($routeData['name'], $routeData['parameters']);
                if ($routeData['name'] === 'platform.order.create.thanks') {
                    $params['orderNumber'] = $fixtures->orderNumber;
                }

                $response = TestResponse::fromBaseResponse($this->get(route($routeData['name'], $params)));

                expect($response->getStatusCode())->toBeIn(
                    [302, 401, 403],
                    "Guest should be blocked on route {$routeData['name']}"
                );
            }
        }

        foreach (FrontRouteStatusSupport::guestScenarios() as [$scenario]) {
            FrontRouteStatusSupport::applyScenario($scenario, $fixtures);

            $cartResponse = $this->get(route('platform.shop.cart'));
            $checkoutResponse = $this->get(route('platform.shop.checkout'));
            $checkoutTestResponse = $this->get(route('platform.shop.checkout.test'));

            $cartResponse = TestResponse::fromBaseResponse($cartResponse);
            $checkoutResponse = TestResponse::fromBaseResponse($checkoutResponse);
            $checkoutTestResponse = TestResponse::fromBaseResponse($checkoutTestResponse);

            $cartExpectations = FrontRouteExpectations::specific('platform.shop.cart', $scenario['key']);
            $checkoutExpectations = FrontRouteExpectations::specific('platform.shop.checkout', $scenario['key']);

            expect($cartResponse->getStatusCode())->toBeIn(
                $cartExpectations,
                "Route platform.shop.cart returned {$cartResponse->getStatusCode()} in scenario {$scenario['key']}"
            );
            expect($checkoutResponse->getStatusCode())->toBeIn(
                $checkoutExpectations,
                "Route platform.shop.checkout returned {$checkoutResponse->getStatusCode()} in scenario {$scenario['key']}"
            );
            expect($checkoutTestResponse->getStatusCode())->toBeIn(
                $checkoutExpectations,
                "Route platform.shop.checkout.test returned {$checkoutTestResponse->getStatusCode()} in scenario {$scenario['key']}"
            );
        }
    });

}
