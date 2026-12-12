<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingAttentionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProviderProfile $hotel;

    private ProviderProfile $clinic;

    private User $tourist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
        $this->admin = User::factory()->admin()->create();
        $this->tourist = User::factory()->tourist()->create(['name' => 'سارة الأحمد', 'email' => 'sara@example.com']);
        $this->hotel = ProviderProfile::factory()->create(['business_name' => 'فندق بيت الورد']);
        $this->clinic = ProviderProfile::factory()->create(['business_name' => 'عيادة الشام']);
    }

    private function booking(ProviderProfile $provider, string $status, int $hoursOld, array $attributes = []): Booking
    {
        return Booking::factory()->withStatus($status)->create([
            'service_id' => Service::factory()->state(['provider_id' => $provider->id, 'name' => 'خدمة '.$provider->business_name]),
            'user_id' => $this->tourist->id,
            'created_at' => now()->subHours($hoursOld),
            'updated_at' => now(),
            ...$attributes,
        ]);
    }

    public function test_only_a_verified_admin_reaches_the_follow_up(): void
    {
        $this->getJson(route('admin.bookings.attention'))->assertUnauthorized();

        foreach ([User::factory()->tourist()->create(), $this->hotel->user] as $user) {
            $this->actingAs($user)->getJson(route('admin.bookings.attention'))->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->unverified()->create())->getJson(route('admin.bookings.attention'))
            ->assertForbidden()
            ->assertJsonPath('reason', 'email_unverified');

        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))->assertOk();
    }

    public function test_it_lists_late_rejected_and_failed_bookings_oldest_first(): void
    {
        $failed = $this->booking($this->hotel, 'failed', 80);
        $late = $this->booking($this->hotel, 'pending', 30);
        $rejected = $this->booking($this->clinic, 'rejected', 2);
        $this->booking($this->hotel, 'pending', 23);
        $this->booking($this->hotel, 'confirmed', 500);
        $this->booking($this->hotel, 'cancelled', 500);
        $this->booking($this->hotel, 'cancel_requested', 500);

        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $failed->id)
            ->assertJsonPath('data.0.kind', 'failed')
            ->assertJsonPath('data.0.age_hours', 80)
            ->assertJsonPath('data.1.id', $late->id)
            ->assertJsonPath('data.1.kind', 'late')
            ->assertJsonPath('data.2.id', $rejected->id)
            ->assertJsonPath('data.2.kind', 'rejected')
            ->assertJsonPath('data.2.provider.name', 'عيادة الشام')
            ->assertJsonPath('data.2.customer.email', 'sara@example.com')
            ->assertJsonPath('counts', ['late' => 1, 'rejected' => 1, 'failed' => 1, 'cancel_failed' => 0]);
    }

    public function test_a_sending_booking_becomes_late_and_old_rejected_ones_stay_listed(): void
    {
        $sending = $this->booking($this->hotel, 'sending', 25);
        $oldRejected = $this->booking($this->hotel, 'rejected', 24 * 200);

        $ids = collect($this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))->json('data'))->pluck('id');

        $this->assertSame([$oldRejected->id, $sending->id], $ids->all());
    }

    public function test_it_filters_by_kind_and_by_provider_and_counts_follow_the_provider(): void
    {
        $late = $this->booking($this->hotel, 'pending', 30);
        $this->booking($this->hotel, 'failed', 5);
        $this->booking($this->clinic, 'pending', 48);
        $this->booking($this->clinic, 'rejected', 5);

        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention', ['kind' => 'late', 'provider_id' => $this->hotel->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $late->id)
            ->assertJsonPath('counts', ['late' => 1, 'rejected' => 0, 'failed' => 1, 'cancel_failed' => 0]);

        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention', ['kind' => 'rejected']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('counts', ['late' => 2, 'rejected' => 1, 'failed' => 1, 'cancel_failed' => 0]);
    }

    public function test_the_input_is_validated(): void
    {
        foreach ([['kind' => 'confirmed'], ['provider_id' => 'abc'], ['provider_id' => 999999]] as $query) {
            $this->actingAs($this->admin)->getJson(route('admin.bookings.attention', $query))->assertUnprocessable();
        }
    }

    public function test_the_list_is_paginated_with_ties_broken_by_id(): void
    {
        $bookings = collect(range(1, 22))->map(fn () => $this->booking($this->hotel, 'rejected', 10));

        $first = $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'));
        $second = $this->actingAs($this->admin)->getJson(route('admin.bookings.attention', ['page' => 2]));

        $first->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 22);
        $this->assertSame($bookings->pluck('id')->all(), [...$first->json('data.*.id'), ...$second->json('data.*.id')]);
    }

    public function test_it_shows_the_provider_email_and_primary_phone_even_when_the_phone_is_private(): void
    {
        $this->hotel->user->update(['email' => 'hotel@example.com']);
        $this->hotel->contacts()->createMany([
            ['type' => 'phone', 'value' => '+963 11 111 1111', 'is_primary' => false, 'is_public' => true],
            ['type' => 'phone', 'value' => '+963 944 000 111', 'is_primary' => true, 'is_public' => false],
            ['type' => 'whatsapp', 'value' => '+963 933 999 999', 'is_primary' => true, 'is_public' => true],
        ]);
        $this->clinic->user->update(['email' => 'clinic@example.com']);
        $this->booking($this->hotel, 'failed', 5);
        $this->booking($this->clinic, 'rejected', 4);

        $response = $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))->assertOk();

        $response->assertJsonPath('data.0.provider.email', 'hotel@example.com')
            ->assertJsonPath('data.0.provider.phone', '+963 944 000 111')
            ->assertJsonPath('data.1.provider.email', 'clinic@example.com')
            ->assertJsonPath('data.1.provider.phone', null);
        $this->assertSame(['id', 'name', 'email', 'phone'], array_keys($response->json('data.0.provider')));
        $this->assertStringNotContainsString('933 999 999', $response->getContent());
    }

    public function test_the_phone_falls_back_to_the_first_phone_when_none_is_primary(): void
    {
        $this->hotel->contacts()->createMany([
            ['type' => 'phone', 'value' => '+963 11 111 1111', 'is_primary' => false, 'is_public' => false],
            ['type' => 'phone', 'value' => '+963 11 222 2222', 'is_primary' => false, 'is_public' => true],
        ]);
        $this->booking($this->hotel, 'failed', 5);

        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))
            ->assertJsonPath('data.0.provider.phone', '+963 11 111 1111');
    }

    public function test_the_provider_details_do_not_add_a_query_per_booking(): void
    {
        $this->booking($this->hotel, 'failed', 5);
        DB::enableQueryLog();
        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))->assertOk();
        $queriesForOne = count(DB::getQueryLog());

        foreach (range(1, 6) as $number) {
            $provider = ProviderProfile::factory()->create();
            $provider->contacts()->create(['type' => 'phone', 'value' => '+963 11 000 000'.$number, 'is_primary' => true, 'is_public' => false]);
            $this->booking($provider, 'failed', 5);
        }
        DB::flushQueryLog();
        $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))->assertOk()->assertJsonCount(7, 'data');

        $this->assertSame($queriesForOne, count(DB::getQueryLog()));
    }

    public function test_the_resource_exposes_no_secrets_or_integration_data(): void
    {
        $provider = ProviderProfile::factory()->create();
        $provider->integration()->create([
            'base_url' => 'https://vbp.test/providers/beit-alward/',
            'status_path' => '/bookings/{reference}',
            'status_method' => 'GET',
            'auth_token' => 'secret-provider-token',
        ]);
        $this->booking($provider, 'failed', 3, ['last_error' => 'Connection timed out after 10000 milliseconds']);

        $response = $this->actingAs($this->admin)->getJson(route('admin.bookings.attention'))
            ->assertOk()
            ->assertJsonPath('data.0.last_error', 'Connection timed out after 10000 milliseconds');

        $this->assertStringNotContainsString('secret-provider-token', $response->getContent());
        $this->assertStringNotContainsString('vbp.test', $response->getContent());
        $this->assertSame(
            ['id', 'kind', 'status', 'age_hours', 'service', 'provider', 'customer', 'start_date', 'end_date', 'persons', 'quoted_price', 'external_reference', 'attempt_count', 'last_error', 'created_at'],
            array_keys($response->json('data.0')),
        );
    }
}
