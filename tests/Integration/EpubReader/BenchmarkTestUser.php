<?php

declare(strict_types=1);

namespace Tests\Integration\EpubReader;

use Illuminate\Foundation\Auth\User as Authenticatable;

class BenchmarkTestUser extends Authenticatable
{
    protected $table = 'benchmark_test_users';

    protected $guarded = [];

    public $timestamps = false;
}
