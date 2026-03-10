<?php

namespace Tests\Feature;

use CptwAndYunwu\EpubReader\Services\EbookService;

class CacheTestableEbookService extends EbookService
{
    public array $mockResult = [];

    public string $lastUrl = '';

    protected function runLocationFetch(string $targetUrl): array
    {
        $this->lastUrl = $targetUrl;

        return $this->mockResult;
    }

    protected function runNodeLocationFetch(string $url): array
    {
        $this->lastUrl = $url;

        return $this->mockResult;
    }

    protected function resolveScriptPath(): string
    {
        return 'script';
    }

    protected function resolveNodeBinary(): ?string
    {
        return 'node';
    }
}
