<?php

namespace Tests;

use App\Services\Booking\HostResolver;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeHostResolver;

abstract class TestCase extends BaseTestCase
{
    protected FakeHostResolver $dns;

    /**
     * Keep seeded uploads out of the real public/uploads folder, and DNS lookups off the network.
     * The fake uploads disk has a folder per test process, so two test runs at once cannot wipe each other's files.
     */
    protected function setUp(): void
    {
        parent::setUp();

        (new Filesystem)->deleteDirectory($this->uploadsRoot());
        Storage::set('uploads', Storage::createLocalDriver(['root' => $this->uploadsRoot()]));
        $this->dns = new FakeHostResolver;
        $this->app->instance(HostResolver::class, $this->dns);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->uploadsRoot());

        parent::tearDown();
    }

    private function uploadsRoot(): string
    {
        return storage_path('framework/testing/disks/uploads-'.getmypid());
    }
}
