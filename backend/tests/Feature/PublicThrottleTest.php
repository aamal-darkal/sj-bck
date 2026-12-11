<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_reads_share_one_limit_per_address(): void
    {
        $this->freezeTime();

        for ($i = 0; $i < 60; $i++) {
            $this->getJson(route('places.index'))->assertOk();
            $this->getJson(route('catalog.governorates.index'))->assertOk();
        }

        $this->getJson(route('places.index'))
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'too_many_attempts')
            ->assertHeader('Retry-After');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->getJson(route('places.index'))->assertOk();
    }

    public function test_every_public_read_is_throttled(): void
    {
        $public = [
            'catalog.categories.index', 'catalog.interests.index', 'catalog.transport-modes.index',
            'catalog.governorates.index', 'catalog.complaint-reasons.index',
            'group-trips.index', 'group-trips.show', 'places.index', 'places.show',
            'services.index', 'services.show', 'places.ratings.index', 'services.ratings.index',
        ];

        foreach ($public as $name) {
            $this->assertContains('throttle:public-reads', Route::getRoutes()->getByName($name)->gatherMiddleware(), $name);
        }
    }

    public function test_map_points_have_a_higher_limit_of_their_own(): void
    {
        $this->freezeTime();

        for ($i = 0; $i < 600; $i++) {
            $this->getJson(route('map.points'))->assertOk();
        }

        $this->getJson(route('map.points'))->assertTooManyRequests()->assertJsonPath('reason', 'too_many_attempts');
        $this->getJson(route('places.index'))->assertOk();
    }

    public function test_login_is_limited_per_address_across_different_emails(): void
    {
        $this->freezeTime();

        for ($i = 0; $i < 30; $i++) {
            $this->postJson(route('auth.login'), ['email' => "person{$i}@example.com", 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->postJson(route('auth.login'), ['email' => 'another@example.com', 'password' => 'wrong-password'])
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'too_many_attempts');
    }
}
