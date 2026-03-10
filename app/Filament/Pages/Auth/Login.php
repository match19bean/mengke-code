<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Services\ToolService;
use App\Traits\WithRateLimiting;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\MultiFactor\Contracts\HasBeforeChallengeHook;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class Login extends \Filament\Auth\Pages\Login
{
    use WithRateLimiting;

    public function mount(): void
    {
        if ($this->shouldRedirectToUnlocking()) {
            $this->redirect('https://unlocking.today/admin');

            return;
        }

        parent::mount();
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $maxAttempts = (int) config('project.login_max_attempts', 5);
            $decaySeconds = (int) config('project.login_decay_seconds', 60);

            $this->rateLimit(maxAttempts: $maxAttempts, decaySeconds: $decaySeconds);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        $this->ensureActiveUser($data);

        $authGuard = Filament::auth();
        $authProvider = $authGuard->getProvider(); /** @phpstan-ignore-line */
        $credentials = $this->getCredentialsFromFormData($data);
        /** @var Authenticatable|null $user */
        $user = $authProvider->retrieveByCredentials($credentials);
        $panel = Filament::getCurrentOrDefaultPanel();

        if ($panel === null) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        if ((! $user) || (! $authProvider->validateCredentials($user, $credentials))) {
            $this->userUndertakingMultiFactorAuthentication = null;
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        if ($user instanceof FilamentUser && (! $user->canAccessPanel($panel))) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        if (filled($this->userUndertakingMultiFactorAuthentication) && (decrypt($this->userUndertakingMultiFactorAuthentication) === $user->getAuthIdentifier())) {
            $this->multiFactorChallengeForm->validate();
        } else {
            foreach (Filament::getMultiFactorAuthenticationProviders() as $multiFactorAuthenticationProvider) {
                if (! $multiFactorAuthenticationProvider->isEnabled($user)) {
                    continue;
                }

                $this->userUndertakingMultiFactorAuthentication = encrypt($user->getAuthIdentifier());

                if ($multiFactorAuthenticationProvider instanceof HasBeforeChallengeHook) {
                    $multiFactorAuthenticationProvider->beforeChallenge($user);
                }

                break;
            }

            if (filled($this->userUndertakingMultiFactorAuthentication)) {
                $this->multiFactorChallengeForm->fill();

                return null;
            }
        }

        if (! $authGuard->attempt($credentials, $data['remember'] ?? false)) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        $this->clearRateLimiter(method: 'authenticate', component: static::class);
        Session::put('filament_admin_mfa_passed', true);

        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function throwFailureValidationException(): never
    {
        $method = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2)[1]['function'];
        $component = static::class;
        $maxAttempts = (int) config('project.login_max_attempts', 5);
        $decaySeconds = (int) config('project.login_decay_seconds', 86400);

        $data = $this->form->getState();
        $email = $data['email'] ?? null;

        if ($email) {
            $key = $this->getRateLimitKey($method, $component);
            $ip = ToolService::getRealIpAddr();

            \Illuminate\Support\Facades\Cache::put(
                $key . ':metadata',
                [
                    'ip'        => $ip,
                    'email'     => $email,
                    'component' => $component,
                    'method'    => $method,
                    'failed_at' => now()->toDateTimeString(),
                    'attempts'  => RateLimiter::attempts($key),
                ],
                $decaySeconds
            );

            app(\App\Services\RateLimiterService::class)->registerKey($key, $decaySeconds);
        }

        $remaining = RateLimiter::remaining($key = $this->getRateLimitKey($method, $component), maxAttempts: $maxAttempts) + 1;
        throw ValidationException::withMessages([
            'data.email' => __('filament-panels::pages/auth/login.messages.failed') . "（還有 {$remaining} 次機會，否則帳號將暫時鎖定）",
        ]);
    }

    /**
     * @param int $maxAttempts
     * @param int $decaySeconds
     * @param string|null $method
     * @param class-string|null $component
     * @return void
     */
    protected function rateLimit($maxAttempts, $decaySeconds = 60, $method = null, $component = null)
    {
        if (ToolService::isIpInWhiteList()) {
            return;
        }

        $method = is_string($method) ? $method : $this->resolveCallingMethod();

        $component = is_string($component) ? $component : static::class;
        $maxAttempts = (int) $maxAttempts;
        $decaySeconds = (int) $decaySeconds;

        $key = $this->getRateLimitKey($method, $component);
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $ip = ToolService::getRealIpAddr();
            $secondsUntilAvailable = RateLimiter::availableIn($key);
            throw new TooManyRequestsException($component, $method, $ip, $secondsUntilAvailable);
        }

        $this->hitRateLimiter($method, $decaySeconds, $component);
    }

    protected function shouldRedirectToUnlocking(): bool
    {
        $currentHost = parse_url(url()->current(), PHP_URL_HOST);

        if ($currentHost === null) {
            return false;
        }

        return in_array($currentHost, ['aitehub.com', 'jenny-clinic.com', 'yunwu.org.tw'], true);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function ensureActiveUser(array $data): void
    {
        $email = trim((string) ($data['email'] ?? ''));

        if ($email === '') {
            return;
        }

        $user = User::query()
            ->select(['id', 'active'])
            ->where('email', $email)
            ->first();

        if ($user instanceof User && ! $user->active) {
            throw ValidationException::withMessages([
                'data.email' => trans('auth.disable'),
            ]);
        }
    }
}
