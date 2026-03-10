<?php

namespace Tests\Feature;

use CptwAndYunwu\EpubReader\Services\EbookService;

class NodeTestableEbookService extends EbookService
{
    /**
     * @var array{output: string, error: string, exit_code: int|null, command: string}
     */
    public array $mockResult = [
        'output'    => '',
        'error'     => '',
        'exit_code' => 0,
        'command'   => 'node',
    ];

    public string $lastUrl = '';

    public int $runNodeCallCount = 0;

    /**
     * Override runLocationFetch to allow mocking Node script output
     */
    protected function runLocationFetch(string $targetUrl): array
    {
        $this->lastUrl = $targetUrl;
        $this->runNodeCallCount++;

        return $this->mockResult;
    }

    /**
     * Override runNodeLocationFetch to allow mocking Node script output
     */
    protected function runNodeLocationFetch(string $url): array
    {
        $this->lastUrl = $url;
        $this->runNodeCallCount++;

        return $this->mockResult;
    }

    /**
     * Expose script path for testing
     */
    public function getScriptPath(): string
    {
        return $this->resolveScriptPath();
    }

    /**
     * Expose node binary path for testing
     */
    public function getNodeBinary(): ?string
    {
        return $this->resolveNodeBinary();
    }
}
