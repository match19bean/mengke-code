<?php

namespace Tests\Feature;

use CptwAndYunwu\EpubReader\Services\EpubPackageManifestBuilder;

class FakeManifestBuilder extends EpubPackageManifestBuilder
{
    public function __construct(private array $manifest)
    {
    }

    public function fromBinary(string $binary): array
    {
        return $this->manifest;
    }
}
