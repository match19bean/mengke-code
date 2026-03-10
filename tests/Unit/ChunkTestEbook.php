<?php

namespace Tests\Unit;

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;

class ChunkTestEbook implements EbookableContract
{
    public function __construct(private string $eisbn, private string $storagePath)
    {
    }

    public function getEbookId(): int|string
    {
        return 1;
    }

    public function getEbookEisbn(): string
    {
        return $this->eisbn;
    }

    public function getEbookTitle(): string
    {
        return 'Chunk Test Book';
    }

    public function getEbookStoragePath(): string
    {
        return $this->storagePath;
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
