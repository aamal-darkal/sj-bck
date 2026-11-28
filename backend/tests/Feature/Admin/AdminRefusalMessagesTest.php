<?php

namespace Tests\Feature\Admin;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRefusalMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocking_an_admin_explains_the_refusal(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs(User::factory()->mainAdmin()->create())
            ->patchJson(route('admin.users.status.update', $admin), ['status' => 'blocked'])
            ->assertForbidden()
            ->assertJsonPath('message', 'لا يمكن تغيير حالة حساب مدير.');

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_reviewing_a_reviewed_provider_explains_the_refusal(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'rejected', 'review_note' => 'سبب'])
            ->assertForbidden()
            ->assertJsonPath('message', 'تمت مراجعة حساب هذا المزود مسبقاً.');

        $this->assertSame('approved', $profile->fresh()->account_status);
    }
}
