<?php

namespace Tests\Unit;

use CptwAndYunwu\EpubReader\Services\EpubPackageManifestBuilder;

class FakeChunkManifestBuilder extends EpubPackageManifestBuilder
{
    public function __construct(private array $manifest)
    {
    }

    public function fromBinary(string $binary): array
    {
        return $this->manifest;
    }
}
