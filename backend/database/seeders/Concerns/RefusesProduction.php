<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

trait RefusesProduction
{
    /**
     * Demo accounts share a public password, so they are never created on a production server.
     */
    private function refuseProduction(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException(class_basename($this).' creates demo data and does not run in production.');
        }
    }
}
