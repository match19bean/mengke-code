<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;

trait RefreshDatabaseWithoutSeed
{
    use RefreshDatabase;

    protected function shouldSeed()
    {
        return false;
    }
}
