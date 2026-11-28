<?php

namespace Tests\Feature\Admin;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountVerificationListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_list_and_details_report_email_verification(): void
    {
        $admin = User::factory()->admin()->create();
        $unverified = User::factory()->tourist()->unverified()->create();

        $this->actingAs($admin)->getJson(route('admin.users.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $unverified->id)
            ->assertJsonPath('data.0.email_verified', false)
            ->assertJsonPath('data.1.email_verified', true);

        $this->actingAs($admin)->getJson(route('admin.users.show', $unverified))
            ->assertJsonPath('data.email_verified', false);
    }

    public function test_providers_list_reports_each_account_email_verification(): void
    {
        $admin = User::factory()->admin()->create();
        $verified = ProviderProfile::factory()->pending()->create();
        $unverified = ProviderProfile::factory()->pending()->for(User::factory()->provider()->unverified())->create();

        $response = $this->actingAs($admin)->getJson(route('admin.providers.index'))->assertOk();

        $this->assertSame(
            [$verified->id => true, $unverified->id => false],
            collect($response->json('data'))->mapWithKeys(fn (array $provider): array => [$provider['id'] => $provider['user']['email_verified']])->all(),
        );
    }
}
