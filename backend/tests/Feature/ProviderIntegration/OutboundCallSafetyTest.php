<?php

namespace Tests\Feature\ProviderIntegration;

use App\Jobs\SendBookingToProvider;
use App\Models\Booking;
use App\Models\User;
use App\Services\Booking\BookingHostGuard;
use App\Services\Booking\ProviderBookingClient;
use App\Services\Booking\ProviderCallFailed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\Feature\Bookings\BookingTestHelpers;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/**
 * Calls to booking systems are checked at request time, pinned to the checked address, and never follow redirects.
 */
class OutboundCallSafetyTest extends TestCase
{
    use BookingTestHelpers;
    use RefreshDatabase;

    private User $tourist;

    /** @var list<array{url: string, resolve: mixed}> */
    private array $calls = [];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tourist = $this->tourist();
    }

    /**
     * Records the URL and the curl resolve pin of every call, and answers with the given response.
     */
    private function provider(mixed $response = null): void
    {
        Http::fake(function (Request $request, array $options) use ($response) {
            $this->calls[] = ['url' => $request->url(), 'resolve' => $options['curl'][CURLOPT_RESOLVE] ?? null];

            return $response ?? Http::response(['reference' => 'VBP-1', 'status' => 'pending']);
        });
    }

    private function client(): ProviderBookingClient
    {
        return app(ProviderBookingClient::class);
    }

    public function test_every_call_connects_to_the_address_that_was_checked(): void
    {
        $this->provider();
        $this->dns->answer('vbp.test', ['93.184.216.34']);
        $booking = $this->booking('sending');

        $this->client()->create($booking);
        $booking->update(['external_reference' => 'VBP-1', 'status' => 'pending']);
        $this->client()->status($booking);
        $this->client()->cancel($booking);
        $this->client()->checkConnection($booking->service->provider->integration);

        $this->assertCount(4, $this->calls);
        foreach ($this->calls as $call) {
            $this->assertSame(['vbp.test:443:93.184.216.34'], $call['resolve'], $call['url']);
        }
    }

    public function test_a_host_that_moves_to_an_internal_address_after_saving_is_refused_at_call_time(): void
    {
        $this->provider();
        $owner = $this->bookableService()->provider;
        $this->dns->answer('booking.example.com', ['93.184.216.34']);

        $this->actingAs($owner->user)->putJson(route('provider.integration.update'), [
            'base_url' => 'https://booking.example.com',
            'status_path' => '/bookings/{reference}',
            'status_method' => 'GET',
            'cancel_path' => '/bookings/{reference}/cancel',
            'cancel_method' => 'POST',
            'auth_token' => 'secret',
        ])->assertOk();

        $this->dns->answer('booking.example.com', ['169.254.169.254']);
        $booking = $this->booking('sending', ['service' => $owner->services()->first(), 'attempt_count' => 0]);

        SendBookingToProvider::dispatch($booking);
        $this->assertSame('failed', $booking->fresh()->status);
        $this->assertStringContainsString('169.254.169.254', $booking->fresh()->last_error);

        $this->actingAs($owner->user)->postJson(route('provider.integration.test'))
            ->assertOk()
            ->assertJsonPath('data.ok', false)
            ->assertJsonPath('data.message', 'عنوان نظام الحجز يشير إلى شبكة داخلية، فلا تتصل به المنصة.');

        $polled = $this->booking('pending', ['service' => $owner->services()->first()]);
        try {
            $this->client()->status($polled);
            $this->fail('The status call should be refused.');
        } catch (ProviderCallFailed $exception) {
            $this->assertFalse($exception->retryable);
        }

        $this->assertSame([], $this->calls, 'nothing was sent to the internal address');
    }

    public function test_a_host_with_any_internal_address_is_refused(): void
    {
        $this->provider();
        $this->dns->answer('vbp.test', ['93.184.216.34', '10.0.0.7']);

        $this->expectException(ProviderCallFailed::class);
        $this->client()->status($this->booking('pending'));
    }

    public function test_internal_addresses_are_refused_for_every_range_and_allowed_only_for_local_development(): void
    {
        $this->provider();
        $booking = $this->booking('pending');

        foreach (['127.0.0.1', '10.1.2.3', '172.16.0.1', '192.168.1.1', '169.254.169.254', '0.0.0.0', '::1', 'fe80::1', 'fd00::1'] as $address) {
            $this->dns->answer('vbp.test', [$address]);

            try {
                $this->client()->status($booking);
                $this->fail("{$address} should be refused.");
            } catch (ProviderCallFailed) {
            }
        }
        $this->assertSame([], $this->calls);

        config(['services.booking.allow_private_hosts' => true]);
        $this->client()->status($booking);
        $this->assertCount(1, $this->calls);
        $this->assertNull($this->calls[0]['resolve'], 'no pin when internal hosts are allowed');
    }

    public function test_without_curl_calls_fail_closed_instead_of_going_out_unpinned(): void
    {
        $this->provider();
        $guard = Mockery::mock(BookingHostGuard::class, [$this->dns])->makePartial();
        $guard->shouldReceive('canPinConnections')->andReturn(false);
        $this->app->instance(BookingHostGuard::class, $guard);
        $booking = $this->booking('sending', ['attempt_count' => 0]);

        SendBookingToProvider::dispatch($booking);
        $this->assertSame('failed', $booking->fresh()->status);
        $this->assertStringContainsString('need the PHP curl extension', $booking->fresh()->last_error);

        $check = $this->client()->checkConnection($booking->service->provider->integration);
        $this->assertFalse($check->ok);
        $this->assertSame([], $this->calls, 'nothing was sent unpinned');

        config(['services.booking.allow_private_hosts' => true]);
        $this->client()->status($this->booking('pending'));
        $this->assertCount(1, $this->calls, 'local development needs no pin');
    }

    public function test_a_name_that_does_not_resolve_is_a_retryable_failure(): void
    {
        $this->provider();
        $this->dns->answer('vbp.test', []);

        try {
            $this->client()->status($this->booking('pending'));
            $this->fail('An unresolvable host should fail.');
        } catch (ProviderCallFailed $exception) {
            $this->assertTrue($exception->retryable);
        }
    }

    public function test_redirects_are_not_followed_even_from_a_public_address(): void
    {
        $this->provider(Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']));
        $booking = $this->booking('sending', ['attempt_count' => 0]);

        SendBookingToProvider::dispatch($booking);

        $this->assertCount(1, $this->calls, 'the redirect was not followed');
        $this->assertStringStartsWith('https://vbp.test/', $this->calls[0]['url']);
        $this->assertSame('failed', $booking->fresh()->status);
        $this->assertStringContainsString('redirects are not followed', $booking->fresh()->last_error);

        $check = $this->client()->checkConnection($booking->service->provider->integration);
        $this->assertFalse($check->ok);
        $this->assertSame(302, $check->httpStatus);
        $this->assertCount(2, $this->calls);
        $this->assertNotContains('http://169.254.169.254/latest/meta-data/', array_column($this->calls, 'url'));
    }

    public function test_saving_a_name_that_does_not_resolve_is_refused_with_its_own_message(): void
    {
        $owner = $this->bookableService()->provider;
        $this->dns->answer('typo.example.com', []);

        $this->actingAs($owner->user)->putJson(route('provider.integration.update'), [
            'base_url' => 'https://typo.example.com',
            'status_path' => '/bookings/{reference}',
            'status_method' => 'GET',
            'auth_token' => 'secret',
        ])->assertJsonValidationErrors(['base_url' => 'تعذّر العثور على هذا العنوان؛ تحقّق من اسم النطاق.']);

        $this->assertInstanceOf(FakeHostResolver::class, $this->dns);
        $this->assertSame(0, Booking::count());
    }
}
