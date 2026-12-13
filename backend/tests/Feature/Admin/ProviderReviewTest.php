<?php

namespace Tests\Feature\Admin;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProviderReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_pending_providers_by_default(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = ProviderProfile::factory()->pending()->create();
        ProviderProfile::factory()->create();

        $this->actingAs($admin)->getJson(route('admin.providers.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.user.email', $pending->user->email);
    }

    public function test_admin_can_filter_providers_by_status(): void
    {
        $admin = User::factory()->admin()->create();
        ProviderProfile::factory()->pending()->create();
        ProviderProfile::factory()->rejected()->create();

        $this->actingAs($admin)->getJson(route('admin.providers.index', ['account_status' => 'rejected']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.account_status', 'rejected');
    }

    public function test_a_provider_with_an_unverified_email_cannot_be_approved_but_can_be_rejected(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->pending()->create();
        $profile->user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'approved'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_status' => 'لا يمكن قبول المزود قبل تأكيد بريده الإلكتروني.']);

        $this->assertSame('pending', $profile->fresh()->account_status);
        Notification::assertNothingSent();

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'rejected', 'review_note' => 'بيانات ناقصة.'])
            ->assertOk();

        $profile->user->markEmailAsVerified();
        $other = ProviderProfile::factory()->pending()->create();
        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $other), ['account_status' => 'approved'])->assertOk();
    }

    public function test_admin_can_approve_a_pending_provider(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.account_status', 'approved');

        $this->assertSame('approved', $profile->fresh()->account_status);
    }

    public function test_rejection_requires_a_note(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'rejected'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('review_note');

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), [
            'account_status' => 'rejected',
            'review_note' => 'الوثائق غير مكتملة.',
        ])->assertOk()->assertJsonPath('data.review_note', 'الوثائق غير مكتملة.');
    }

    public function test_already_reviewed_provider_cannot_be_reviewed_again(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($admin)->patchJson(route('admin.providers.review.update', $profile), [
            'account_status' => 'rejected',
            'review_note' => 'سبب ما.',
        ])->assertForbidden();

        $this->assertSame('approved', $profile->fresh()->account_status);
    }

    public function test_non_admins_cannot_review_providers(): void
    {
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($profile->user)->getJson(route('admin.providers.index'))->assertForbidden();
        $this->actingAs($profile->user)->patchJson(route('admin.providers.review.update', $profile), ['account_status' => 'approved'])
            ->assertForbidden();

        $this->assertSame('pending', $profile->fresh()->account_status);
    }
}
