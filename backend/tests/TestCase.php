<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Keep seeded uploads out of the real public/uploads folder.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');
    }
}
