<?php

namespace Tests\Feature\ProviderProfile;

use App\Models\ProviderProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactsAndHoursTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function contact(string $type, string $value, bool $primary = false, bool $public = true): array
    {
        return ['type' => $type, 'value' => $value, 'is_primary' => $primary, 'is_public' => $public];
    }

    public function test_provider_replaces_their_contacts(): void
    {
        $profile = ProviderProfile::factory()->create();
        $profile->contacts()->create($this->contact('phone', '+963 11 000 0000'));

        $this->actingAs($profile->user)
            ->putJson(route('provider.contacts.update'), ['contacts' => [
                $this->contact('phone', '+963 11 123 4567', primary: true),
                $this->contact('phone', '0944123456', public: false),
                $this->contact('telegram', '@yasmin_hotel'),
                $this->contact('website', 'https://yasmin.example.com'),
            ]])
            ->assertOk()
            ->assertJsonCount(4, 'data.contacts')
            ->assertJsonPath('data.contacts.1.is_public', false);

        $this->assertDatabaseMissing('user_contacts', ['value' => '+963 11 000 0000']);
    }

    public function test_contact_values_must_fit_their_type(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.contacts.update'), ['contacts' => [
                $this->contact('phone', 'call me'),
                $this->contact('whatsapp', '123'),
                $this->contact('telegram', 'yasmin'),
                $this->contact('website', 'yasmin.com'),
                $this->contact('fax', '011 123 4567'),
            ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contacts.0.value', 'contacts.1.value', 'contacts.2.value', 'contacts.3.value', 'contacts.4.type']);
    }

    public function test_only_one_primary_contact_per_type_and_at_most_ten(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.contacts.update'), ['contacts' => [
                $this->contact('phone', '+963 11 123 4567', primary: true),
                $this->contact('whatsapp', '+963 944 123 456', primary: true),
                $this->contact('phone', '+963 11 765 4321', primary: true),
            ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contacts.2.is_primary')
            ->assertJsonMissingValidationErrors('contacts.1.is_primary');

        $this->actingAs($profile->user)
            ->putJson(route('provider.contacts.update'), ['contacts' => array_fill(0, 11, $this->contact('phone', '+963 11 123 4567'))])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contacts');
    }

    public function test_provider_can_remove_all_contacts(): void
    {
        $profile = ProviderProfile::factory()->create();
        $profile->contacts()->create($this->contact('phone', '+963 11 000 0000'));

        $this->actingAs($profile->user)->putJson(route('provider.contacts.update'), ['contacts' => []])
            ->assertOk()
            ->assertJsonPath('data.contacts', []);
    }

    public function test_provider_sets_weekly_hours_with_split_shifts(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.working-hours.update'), ['hours' => [
                ['day_of_week' => 1, 'opens_at' => '16:00', 'closes_at' => '21:00'],
                ['day_of_week' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00'],
                ['day_of_week' => 0, 'opens_at' => '10:00', 'closes_at' => '14:00'],
            ]])
            ->assertOk()
            ->assertJsonCount(3, 'data.working_hours')
            ->assertJsonPath('data.working_hours.0.day_of_week', 0)
            ->assertJsonPath('data.working_hours.1.opens_at', '09:00')
            ->assertJsonPath('data.working_hours.2.opens_at', '16:00');
    }

    public function test_hours_must_close_after_opening_and_shifts_may_not_overlap(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.working-hours.update'), ['hours' => [
                ['day_of_week' => 2, 'opens_at' => '18:00', 'closes_at' => '09:00'],
                ['day_of_week' => 3, 'opens_at' => '09:00', 'closes_at' => '13:00'],
                ['day_of_week' => 3, 'opens_at' => '12:00', 'closes_at' => '16:00'],
            ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hours.0.closes_at', 'hours.2.opens_at']);
    }

    public function test_a_day_has_at_most_two_shifts(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)
            ->putJson(route('provider.working-hours.update'), ['hours' => [
                ['day_of_week' => 4, 'opens_at' => '08:00', 'closes_at' => '10:00'],
                ['day_of_week' => 4, 'opens_at' => '11:00', 'closes_at' => '13:00'],
                ['day_of_week' => 4, 'opens_at' => '14:00', 'closes_at' => '16:00'],
            ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hours.2.day_of_week');
    }

    public function test_pending_providers_edit_and_rejected_providers_cannot(): void
    {
        $pending = ProviderProfile::factory()->pending()->create();
        $rejected = ProviderProfile::factory()->rejected()->create();

        $this->actingAs($pending->user)->putJson(route('provider.working-hours.update'), ['hours' => []])->assertOk();
        $this->actingAs($pending->user)->putJson(route('provider.contacts.update'), ['contacts' => []])->assertOk();

        $this->actingAs($rejected->user)->putJson(route('provider.working-hours.update'), ['hours' => []])->assertForbidden();
        $this->actingAs($rejected->user)->putJson(route('provider.contacts.update'), ['contacts' => []])->assertForbidden();
    }
}
