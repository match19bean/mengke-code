<?php

namespace App\Http\Controllers\Auth;

use App\Support\UrlHelper;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        $postVerificationRedirect = UrlHelper::sanitizeInternalRedirect(
            $request,
            $request->session()->get('url.post_verification_redirect')
        );
        $pendingVerificationRedirect = UrlHelper::sanitizeInternalRedirect(
            $request,
            $request->session()->get('url.pending_verification')
        );
        $fallbackRedirect = route('home', absolute: false).'?verified=1';
        $targetRedirect = $postVerificationRedirect ?? $pendingVerificationRedirect ?? $fallbackRedirect;

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $request->session()->forget('url.pending_verification');
        $request->session()->forget('url.post_verification_redirect');

        return redirect($targetRedirect);
    }
}
