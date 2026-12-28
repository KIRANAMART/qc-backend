<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;

/** Like RefreshDatabase, but without the transaction around the test, so other processes see the data. Delete it yourself. */
trait CommitsForReal
{
    use RefreshDatabase;

    /** @return list<string> */
    protected function connectionsToTransact(): array
    {
        return [];
    }
}
