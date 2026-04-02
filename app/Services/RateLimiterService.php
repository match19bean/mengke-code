<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class RateLimiterService
{
    /**
     * @return Collection<int, array{
     *     key: string,
     *     cache_key: string,
     *     ip: string,
     *     email: string,
     *     failed_at: mixed,
     *     attempts: int,
     *     max_attempts: int,
     *     available_in: int,
     *     locked_until: Carbon,
     *     is_locked: true
     * }>
     */
    public function getLockedIps(): Collection
    {
        $prefix = config('cache.prefix', '');
        $pattern = $prefix.'livewire-rate-limiter:*';

        $keys = $this->getAllCacheKeys($pattern);

        return collect($keys)
            ->map(fn (string $key) => $this->parseRateLimiterKey($key))
            ->filter(fn (?array $data) => $data !== null)
            ->filter(fn (array $data) => $data['is_locked'])
            ->values();
    }

    public function unlockIp(string $key): bool
    {
        RateLimiter::clear($key);

        Cache::forget($key.':metadata');
        $this->forgetKey($key);

        return true;
    }

    /**
     * @param array<int, string> $keys
     */
    public function unlockMultiple(array $keys): int
    {
        $count = 0;
        foreach ($keys as $key) {
            if ($this->unlockIp($key)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return Collection<int, array{
     *     key: string,
     *     cache_key: string,
     *     ip: string,
     *     email: string,
     *     failed_at: mixed,
     *     attempts: int,
     *     max_attempts: int,
     *     available_in: int,
     *     locked_until: Carbon,
     *     is_locked: true
     * }>
     */
    public function findLockedIpsByEmail(string $email): Collection
    {
        $lockedIps = $this->getLockedIps();

        return $lockedIps->filter(fn (array $data) => $data['email'] === $email);
    }

    public function unlockByEmail(string $email): int
    {
        $lockedIps = $this->findLockedIpsByEmail($email);

        $count = 0;
        foreach ($lockedIps as $data) {
            if ($this->unlockIp($data['key'])) {
                $count++;
            }
        }

        return $count;
    }

    public function registerKey(string $key, int $decaySeconds): void
    {
        $this->rememberKey($key, $decaySeconds);
    }

    /**
     * @return array{
     *     key: string,
     *     cache_key: string,
     *     ip: string,
     *     email: string,
     *     failed_at: mixed,
     *     attempts: int,
     *     max_attempts: int,
     *     available_in: int,
     *     locked_until: Carbon,
     *     is_locked: bool
     * }|null
     */
    protected function parseRateLimiterKey(string $cacheKey): ?array
    {
        $prefix = config('cache.prefix', '');
        $key = $prefix ? str_replace($prefix, '', $cacheKey) : $cacheKey;

        if (! str_starts_with($key, 'livewire-rate-limiter:')) {
            return null;
        }

        if (str_ends_with($key, ':metadata')) {
            return null;
        }

        $availableIn = RateLimiter::availableIn($key);

        $attempts = RateLimiter::attempts($key);
        $maxAttempts = config('project.login_max_attempts', 3);

        $isLocked = $attempts >= $maxAttempts && $availableIn > 0;

        if (! $isLocked) {
            return null;
        }

        $metadata = Cache::get($key.':metadata', []);

        return [
            'key'          => $key,
            'cache_key'    => $cacheKey,
            'ip'           => $metadata['ip'] ?? '未知',
            'email'        => $metadata['email'] ?? '未知',
            'failed_at'    => $metadata['failed_at'] ?? null,
            'attempts'     => $attempts,
            'max_attempts' => $maxAttempts,
            'available_in' => $availableIn,
            'locked_until' => Carbon::now()->addSeconds($availableIn),
            'is_locked'    => $isLocked,
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function getAllCacheKeys(string $pattern): array
    {
        $keys = $this->getFallbackKeys();

        if ($keys === []) {
            return [];
        }

        $prefix = (string) config('cache.prefix', '');
        if ($prefix !== '') {
            $keys = array_map(
                fn (string $key): string => str_starts_with($key, $prefix) ? $key : $prefix.$key,
                $keys
            );
        }

        if ($pattern === '') {
            return $keys;
        }

        $normalizedPattern = str_replace('\\*', '.*', preg_quote($pattern, '/'));
        $regex = '/^' . $normalizedPattern . '$/';

        return array_values(array_filter($keys, fn (string $key): bool => (bool) preg_match($regex, $key)));
    }

    protected function rememberKey(string $key, int $decaySeconds): void
    {
        $cacheKey = $this->getKeysCacheKey();
        $keys = Cache::get($cacheKey, []);
        $keys[$key] = true;

        Cache::put($cacheKey, $keys, $decaySeconds);
    }

    protected function forgetKey(string $key): void
    {
        $cacheKey = $this->getKeysCacheKey();
        $keys = Cache::get($cacheKey, []);

        if (! array_key_exists($key, $keys)) {
            return;
        }

        unset($keys[$key]);

        Cache::put($cacheKey, $keys, 600);
    }

    /**
     * @return array<int, string>
     */
    protected function getFallbackKeys(): array
    {
        $keys = Cache::get($this->getKeysCacheKey(), []);

        return array_map('strval', array_keys($keys));
    }

    protected function getKeysCacheKey(): string
    {
        return 'rate-limiter-keys';
    }
}
