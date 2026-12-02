<?php

namespace Tests\Feature;

use App\Models\ProviderBooking;
use Database\Seeders\ProviderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProviderBookingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['providers.password' => 'shared-password']);
        $this->seed(ProviderSeeder::class);
    }

    private function loginAs(string $slug): void
    {
        $this->post("/p/{$slug}/login", ['password' => 'shared-password'])->assertRedirect("/p/{$slug}");
    }

    private function decide(string $slug, ProviderBooking $booking, string $decision = 'confirmed'): TestResponse
    {
        return $this->post("/p/{$slug}/bookings/{$booking->reference}/decision", ['decision' => $decision]);
    }

    private function booking(string $slug, array $changes = []): ProviderBooking
    {
        return ProviderBooking::factory()->create(['provider_code' => $slug, ...$changes]);
    }

    public function test_a_visitor_who_is_not_logged_in_sees_the_login_form_and_no_bookings(): void
    {
        $own = $this->booking('shifa-hospital');

        $this->get('/p/shifa-hospital')->assertOk()->assertSee('name="password"', false)->assertDontSee($own->reference);

        $this->loginAs('sham-smile');
        $this->get('/p/shifa-hospital')->assertOk()->assertSee('name="password"', false)->assertDontSee($own->reference);
    }

    public function test_a_provider_sees_only_its_own_bookings(): void
    {
        $own = $this->booking('shifa-hospital', ['customer_name' => 'عميل الشفاء']);
        $other = $this->booking('sham-smile', ['customer_name' => 'عميل الابتسامة']);

        $this->loginAs('shifa-hospital');

        $this->get('/p/shifa-hospital')
            ->assertOk()
            ->assertSee($own->reference)
            ->assertSee('عميل الشفاء')
            ->assertDontSee($other->reference)
            ->assertDontSee('عميل الابتسامة');
    }

    public function test_the_page_shows_the_customer_phone_and_an_empty_message(): void
    {
        $this->loginAs('shifa-hospital');
        $this->get('/p/shifa-hospital')->assertSee('لا توجد طلبات بعد.');

        $this->booking('shifa-hospital', ['customer_phone' => '+963 944 123 456']);
        $this->get('/p/shifa-hospital')->assertSee('+963 944 123 456')->assertDontSee('لا توجد طلبات بعد.');
    }

    public function test_the_bookings_are_paginated_by_thirty(): void
    {
        $first = $this->booking('shifa-hospital');
        ProviderBooking::factory()->count(30)->create(['provider_code' => 'shifa-hospital']);

        $this->loginAs('shifa-hospital');

        $this->get('/p/shifa-hospital')->assertDontSee($first->reference)->assertSee('?page=2', false);
        $this->get('/p/shifa-hospital?page=2')->assertSee($first->reference);
    }

    public function test_only_pending_bookings_have_decision_buttons(): void
    {
        $pending = $this->booking('shifa-hospital');
        $confirmed = $this->booking('shifa-hospital', ['status' => 'confirmed']);

        $this->loginAs('shifa-hospital');

        $this->get('/p/shifa-hospital')
            ->assertSee("/p/shifa-hospital/bookings/{$pending->reference}/decision", false)
            ->assertDontSee("/p/shifa-hospital/bookings/{$confirmed->reference}/decision", false);
    }

    public function test_a_provider_confirms_or_rejects_its_pending_booking_and_is_sent_back_with_a_message(): void
    {
        $toConfirm = $this->booking('shifa-hospital');
        $toReject = $this->booking('shifa-hospital');

        $this->loginAs('shifa-hospital');

        $this->decide('shifa-hospital', $toConfirm, 'confirmed')
            ->assertRedirect('/p/shifa-hospital')
            ->assertSessionHas('status', "تم تأكيد الحجز {$toConfirm->reference}.");
        $this->decide('shifa-hospital', $toReject, 'rejected')
            ->assertRedirect('/p/shifa-hospital')
            ->assertSessionHas('status', "تم رفض الحجز {$toReject->reference}.");

        $this->assertSame('confirmed', $toConfirm->fresh()->status);
        $this->assertSame('rejected', $toReject->fresh()->status);

        $this->get('/p/shifa-hospital')->assertSee("تم رفض الحجز {$toReject->reference}.");
    }

    public function test_a_booking_that_is_not_pending_keeps_its_status(): void
    {
        $this->loginAs('shifa-hospital');

        foreach (['confirmed', 'rejected', 'cancelled'] as $status) {
            $booking = $this->booking('shifa-hospital', ['status' => $status]);

            foreach (['confirmed', 'rejected'] as $decision) {
                $this->decide('shifa-hospital', $booking, $decision)
                    ->assertRedirect('/p/shifa-hospital')
                    ->assertSessionHas('status', "لا يمكن تغيير الحجز {$booking->reference} لأنه ليس قيد الانتظار.");

                $this->assertSame($status, $booking->fresh()->status);
            }
        }
    }

    public function test_only_confirmed_or_rejected_are_valid_decisions(): void
    {
        $booking = $this->booking('shifa-hospital');
        $this->loginAs('shifa-hospital');

        $this->decide('shifa-hospital', $booking, 'cancelled')->assertSessionHasErrors('decision');
        $this->decide('shifa-hospital', $booking, 'pending')->assertSessionHasErrors('decision');
        $this->post("/p/shifa-hospital/bookings/{$booking->reference}/decision")->assertSessionHasErrors('decision');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_another_providers_booking_is_not_found_and_stays_unchanged(): void
    {
        $other = $this->booking('sham-smile');
        $this->loginAs('shifa-hospital');

        $this->decide('shifa-hospital', $other)->assertNotFound();
        $this->decide('shifa-hospital', $other, 'rejected')->assertNotFound();
        $this->post('/p/shifa-hospital/bookings/VBP-UNKNOWN/decision', ['decision' => 'confirmed'])->assertNotFound();

        $this->assertSame('pending', $other->fresh()->status);
    }

    public function test_a_session_of_one_provider_cannot_decide_on_another_providers_path(): void
    {
        $other = $this->booking('sham-smile');
        $this->loginAs('shifa-hospital');

        $this->decide('sham-smile', $other)->assertRedirect('/p/sham-smile');

        $this->assertSame('pending', $other->fresh()->status);
        $this->assertAuthenticatedAs(
            \App\Models\Provider::where('slug', 'shifa-hospital')->firstOrFail(),
            'provider',
        );
    }

    public function test_a_visitor_who_is_not_logged_in_is_sent_to_the_login_form_and_nothing_changes(): void
    {
        $booking = $this->booking('shifa-hospital');

        $this->decide('shifa-hospital', $booking)->assertRedirect('/p/shifa-hospital');
        $this->post('/p/shifa-hospital/bookings/VBP-UNKNOWN/decision', ['decision' => 'bad'])->assertRedirect('/p/shifa-hospital');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_nobody_can_decide_after_logging_out(): void
    {
        $booking = $this->booking('shifa-hospital');
        $this->loginAs('shifa-hospital');
        $this->post('/p/shifa-hospital/logout');

        $this->decide('shifa-hospital', $booking)->assertRedirect('/p/shifa-hospital');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_the_start_page_lists_the_providers_without_any_booking_data(): void
    {
        $booking = $this->booking('shifa-hospital');

        $this->get('/')
            ->assertOk()
            ->assertSee('مشفى الشفاء الحديث')
            ->assertSee('/p/khuta-sham', false)
            ->assertDontSee($booking->reference)
            ->assertDontSee($booking->customer_name);

        $this->loginAs('shifa-hospital');
        $this->get('/')->assertDontSee($booking->reference);
    }

    public function test_the_shared_dashboard_and_the_global_decision_route_are_gone(): void
    {
        $booking = $this->booking('shifa-hospital');

        $this->post("/bookings/{$booking->id}/decision", ['decision' => 'confirmed'])->assertNotFound();
        $this->get('/?provider=shifa-hospital')->assertDontSee($booking->reference);

        $this->assertSame('pending', $booking->fresh()->status);
    }
}
