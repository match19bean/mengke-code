<?php

namespace App\Http\Middleware;

use App\Support\UrlHelper;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class StoreIntendedUrlMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request):Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestedRedirect = $request->query('redirect') ?? $request->query('intended');
        $previousUrl = UrlHelper::toRelativeIfSameHost(
            $request,
            $requestedRedirect ?? url()->previous()
        );

        if (
            ($request->is('login') || $request->is('register'))
            && $request->method() === 'GET'
            && $previousUrl
        ) {
            $currentIntended = $request->session()->get('url.intended');
            $isLoginPath = Str::startsWith($previousUrl, ['/login', route('login', [], false)]);
            $candidateUrl = ($request->is('register') && $isLoginPath && ! empty($currentIntended))
                ? $currentIntended
                : $previousUrl;

            if (! ($isLoginPath && ! empty($currentIntended))) {
                $request->session()->put('url.intended', $previousUrl);
            }

            $postVerificationRedirect = UrlHelper::sanitizeInternalRedirect($request, $candidateUrl);

            if (
                $request->is('register')
                && $postVerificationRedirect
                && ! $this->isAuthenticationFlowPath($postVerificationRedirect)
            ) {
                $request->session()->put('url.post_verification_redirect', $postVerificationRedirect);
            }
        }

        $routeMiddleware = $request->route()?->gatherMiddleware() ?? [];
        $requiresVerifiedEmail = in_array('verified', $routeMiddleware, true)
            || in_array(EnsureEmailIsVerified::class, $routeMiddleware, true);

        if (
            $request->user()
            && ! $request->user()->hasVerifiedEmail()
            && $request->isMethod('GET')
            && $requiresVerifiedEmail
            && ! $request->routeIs(
                'verification.notice',
                'verification.verify',
                'verification.send',
                'logout',
                'login',
                'register'
            )
        ) {
            $fullUrl = $request->fullUrl();
            $relativeUrl = UrlHelper::toRelativeIfSameHost($request, $fullUrl) ?? $fullUrl;
            $request->session()->put('url.pending_verification', $relativeUrl);
        }

        return $next($request);
    }

    private function isAuthenticationFlowPath(string $path): bool
    {
        return Str::startsWith($path, [
            '/login',
            '/register',
            '/verify-email',
            '/forgot-password',
            '/reset-password',
            '/confirm-password',
            '/logout',
        ]);
    }
}
