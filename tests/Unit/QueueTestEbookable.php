<?php

namespace Tests\Unit;

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;

class QueueTestEbookable implements EbookableContract
{
    public function __construct(
        private int $id,
        private string $eisbn = 'TEST-EISBN',
    ) {
    }

    public function getEbookId(): int|string
    {
        return $this->id;
    }

    public function getEbookEisbn(): string
    {
        return $this->eisbn;
    }

    public function getEbookTitle(): string
    {
        return 'Test Book';
    }

    public function getEbookStoragePath(): string
    {
        return 'publisher/test-book';
    }

    public function getEbookPreviewRatio(): float
    {
        return 0.1;
    }

    public function getEbookStyle(): string
    {
        return 'horizontal';
    }
}
