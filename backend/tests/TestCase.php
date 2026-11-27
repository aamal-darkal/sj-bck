<?php

namespace Tests;

use App\Services\Booking\HostResolver;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeHostResolver;

abstract class TestCase extends BaseTestCase
{
    protected FakeHostResolver $dns;

    /**
     * Keep seeded uploads out of the real public/uploads folder, and DNS lookups off the network.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');
        $this->dns = new FakeHostResolver;
        $this->app->instance(HostResolver::class, $this->dns);
    }
}
