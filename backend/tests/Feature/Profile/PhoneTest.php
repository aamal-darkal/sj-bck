<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use App\Models\UserContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneTest extends TestCase
{
    use RefreshDatabase;

    private function save(User $user, ?string $value)
    {
        return $this->actingAs($user)->putJson(route('profile.phone.update'), ['value' => $value]);
    }

    public function test_a_tourist_without_a_phone_gets_null(): void
    {
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($tourist)->getJson(route('profile.phone.show'))->assertOk()->assertJsonPath('data', null);
    }

    public function test_phone_is_created_updated_and_removed(): void
    {
        $tourist = User::factory()->tourist()->create();

        $this->save($tourist, '+963 944 123 456')->assertCreated()
            ->assertJsonPath('data.value', '+963 944 123 456')
            ->assertJsonPath('data.type', 'phone')
            ->assertJsonPath('data.is_primary', true)
            ->assertJsonPath('data.is_public', false);

        $this->save($tourist, '0944 555 666')->assertOk()->assertJsonPath('data.value', '0944 555 666');
        $this->assertSame(1, $tourist->contacts()->count());

        $this->actingAs($tourist)->getJson(route('profile.phone.show'))->assertJsonPath('data.value', '0944 555 666');

        $this->save($tourist, null)->assertOk()->assertJsonPath('data', null);
        $this->save($tourist, '')->assertOk()->assertJsonPath('data', null);
        $this->assertSame(0, $tourist->contacts()->count());
        $this->actingAs($tourist)->getJson(route('profile.phone.show'))->assertJsonPath('data', null);
    }

    public function test_the_value_is_trimmed(): void
    {
        $tourist = User::factory()->tourist()->create();

        $this->save($tourist, '  0944 555 666  ')->assertCreated()->assertJsonPath('data.value', '0944 555 666');
        $this->assertDatabaseHas('user_contacts', ['user_id' => $tourist->id, 'value' => '0944 555 666']);
    }

    public function test_a_bad_format_is_rejected_and_nothing_changes(): void
    {
        $tourist = User::factory()->tourist()->create();
        $this->save($tourist, '0944 555 666')->assertCreated();

        foreach (['abc', '12', '+', 'مرحبا', '0944-555-666x', str_repeat('1', 21)] as $bad) {
            $this->save($tourist, $bad)->assertUnprocessable()->assertJsonValidationErrors('value');
        }

        $this->actingAs($tourist)->putJson(route('profile.phone.update'), [])
            ->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->assertDatabaseHas('user_contacts', ['user_id' => $tourist->id, 'value' => '0944 555 666']);
    }

    public function test_other_contacts_and_other_users_are_never_touched(): void
    {
        $tourist = User::factory()->tourist()->create();
        $other = User::factory()->tourist()->create();
        $whatsapp = UserContact::create(['user_id' => $tourist->id, 'type' => 'whatsapp', 'value' => '+963 944 000 111', 'is_primary' => true, 'is_public' => false]);
        $secondPhone = UserContact::create(['user_id' => $tourist->id, 'type' => 'phone', 'value' => '011 123 4567', 'is_primary' => false, 'is_public' => true]);
        $othersPhone = UserContact::create(['user_id' => $other->id, 'type' => 'phone', 'value' => '0988 777 666', 'is_primary' => true, 'is_public' => false]);

        $this->actingAs($tourist)->getJson(route('profile.phone.show'))->assertJsonPath('data', null);

        $this->save($tourist, '0944 555 666')->assertCreated();
        $this->save($tourist, '0944 555 777')->assertOk();
        $this->save($tourist, null)->assertOk();

        $this->assertModelExists($whatsapp);
        $this->assertModelExists($secondPhone);
        $this->assertModelExists($othersPhone);
        $this->assertSame('0988 777 666', $othersPhone->fresh()->value);
        $this->assertSame(2, $tourist->contacts()->count());
    }

    public function test_only_verified_tourists_may_use_the_endpoints(): void
    {
        $this->getJson(route('profile.phone.show'))->assertUnauthorized();

        foreach ([User::factory()->provider()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->getJson(route('profile.phone.show'))->assertForbidden();
            $this->save($user, '0944 555 666')->assertForbidden();
        }

        $unverified = User::factory()->tourist()->unverified()->create();
        $this->actingAs($unverified)->getJson(route('profile.phone.show'))
            ->assertForbidden()->assertJsonPath('reason', 'email_unverified');
        $this->save($unverified, '0944 555 666')->assertForbidden();
        $this->assertDatabaseCount('user_contacts', 0);
    }
}
