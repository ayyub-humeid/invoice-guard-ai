<?php

namespace Database\Seeders\Demo\Concerns;

use RuntimeException;

/** Demo fixtures must never run against a real environment. */
trait LocalOnly
{
    protected function guardLocalOnly(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(static::class.' refuses to run outside local/testing.');
        }
    }
}
