<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait FilamentRedirect
{
    protected function getRedirectUrl(): string
    {
        $parameters = $this->getIndexQueryParametersFromPreviousUrl();
        $recordSearchKey = $this->getRecordSearchKey();

        if (filled($recordSearchKey)) {
            $parameters['search'] = $recordSearchKey;
        }

        unset($parameters['page']);

        return $this->getResource()::getUrl('index', parameters: $parameters);
    }

    protected function getRecordSearchKey(): ?string
    {
        $record = $this->getRecord();
        if (! filled($record)) {
            return null;
        }

        /** @var Model $record */
        return (string) $record->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getIndexQueryParametersFromPreviousUrl(): array
    {
        if (! is_string($this->previousUrl) || blank($this->previousUrl)) {
            return [];
        }

        $indexUrl = $this->getResource()::getUrl('index');

        if (! $this->isSamePath($this->previousUrl, $indexUrl)) {
            return [];
        }

        $query = parse_url($this->previousUrl, PHP_URL_QUERY);

        if (! is_string($query) || blank($query)) {
            return [];
        }

        $rawParameters = [];
        parse_str($query, $rawParameters);
        /** @var array<int|string, array<mixed>|string> $rawParameters */

        $parameters = [];
        foreach ($rawParameters as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            $parameters[$key] = $value;
        }

        return $parameters;
    }

    protected function isSamePath(string $leftUrl, string $rightUrl): bool
    {
        return $this->normalizePath(parse_url($leftUrl, PHP_URL_PATH)) === $this->normalizePath(parse_url($rightUrl, PHP_URL_PATH));
    }

    protected function normalizePath(string | null | false $path): string
    {
        if (! is_string($path) || blank($path)) {
            return '/';
        }

        $normalizedPath = '/' . trim($path, '/');

        return $normalizedPath;
    }
}
