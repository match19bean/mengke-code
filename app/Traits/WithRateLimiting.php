<?php

namespace App\Traits;

use App\Services\ToolService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Illuminate\Support\Facades\RateLimiter;

trait WithRateLimiting
{
    /**
     * @param string|null $method
     * @param class-string|null $component
     * @return void
     */
    protected function clearRateLimiter($method = null, $component = null)
    {
        $method = is_string($method) ? $method : $this->resolveCallingMethod();

        $component ??= static::class;

        $key = $this->getRateLimitKey($method, $component);

        RateLimiter::clear($key);
        \Illuminate\Support\Facades\Cache::forget($key . ':metadata');
    }

    /**
     * @param string $method
     * @param class-string|null $component
     */
    protected function getRateLimitKey($method, $component = null): string
    {
        $component ??= static::class;

        return 'livewire-rate-limiter:' . sha1($component . '|' . $method . '|' . ToolService::getRealIpAddr());
    }

    /**
     * @param string|null $method
     * @param int $decaySeconds
     * @param class-string|null $component
     * @return void
     */
    protected function hitRateLimiter($method = null, $decaySeconds = 60, $component = null)
    {
        $method = is_string($method) ? $method : $this->resolveCallingMethod();

        $component ??= static::class;

        $key = $this->getRateLimitKey($method, $component);

        RateLimiter::hit($key, (int) $decaySeconds);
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

    private function resolveCallingMethod(): string
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2);
        $callingFrame = $trace[1] ?? [];
        $function = $callingFrame['function'] ?? null;

        return is_string($function) ? $function : '__invoke';
    }
}
