<?php

namespace Tests\Support;

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;
use CptwAndYunwu\EpubReader\Services\EbookService;

class FakeEbookService extends EbookService
{
    /** @var list<array{method: string, args: array<int, mixed>}> */
    public array $calls = [];

    public function setEbook(EbookableContract $ebookable): static
    {
        $this->calls[] = ['method' => 'setEbook', 'args' => [$ebookable]];

        return $this;
    }

    public function prepareFileSizeAndCache(bool $isDailyCheck = false): string
    {
        $this->calls[] = ['method' => 'prepareFileSizeAndCache', 'args' => [$isDailyCheck]];

        return 'ok';
    }

    public function ensureReaderManifest(): bool
    {
        $this->calls[] = ['method' => 'ensureReaderManifest', 'args' => []];

        return true;
    }

    public function prepareCache(): string
    {
        $this->calls[] = ['method' => 'prepareCache', 'args' => []];

        return 'ok';
    }
}
