<?php

namespace Tests\Unit;

use CptwAndYunwu\EpubReader\Services\AwsKmsService;
use CptwAndYunwu\EpubReader\Support\DataKey;

class FakeAwsKmsService extends AwsKmsService
{
    public function generateDataKey(): DataKey
    {
        return new DataKey(random_bytes(32), 'ciphertext');
    }
}
