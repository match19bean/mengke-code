<?php

declare(strict_types=1);

namespace Tests\Integration\EpubReader;

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;
use Illuminate\Database\Eloquent\Model;

class BenchmarkTestEbook extends Model implements EbookableContract
{
    protected $table = 'benchmark_test_ebooks';

    protected $guarded = [];

    public $timestamps = false;

    public function getEbookId(): int|string
    {
        return $this->getKey();
    }

    public function getEbookEisbn(): string
    {
        return (string) $this->eisbn;
    }

    public function getEbookTitle(): string
    {
        return (string) $this->title;
    }

    public function getEbookStoragePath(): string
    {
        return (string) $this->storage_path;
    }

    public function getEbookPreviewRatio(): float
    {
        return (float) $this->preview_ratio;
    }

    public function getEbookStyle(): string
    {
        return (string) $this->style;
    }
}
