<?php

namespace Tests\Feature\Auth;

use App\Models\Category;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tourist_can_register_and_receives_a_token(): void
    {
        Notification::fake();

        $response = $this->postJson(route('auth.register'), [
            'name' => 'سارة أحمد',
            'email' => 'sara@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'tourist')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonStructure(['token']);

        $user = User::where('email', 'sara@example.com')->sole();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_tourist_registration_cannot_choose_a_role(): void
    {
        $this->postJson(route('auth.register'), [
            'name' => 'سارة أحمد',
            'email' => 'sara@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.role', 'tourist');
    }

    public function test_registration_rejects_a_taken_email(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->postJson(route('auth.register'), [
            'name' => 'سارة أحمد',
            'email' => 'sara@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_validation_messages_are_in_arabic(): void
    {
        $this->postJson(route('auth.register'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'حقل البريد الإلكتروني مطلوب.']);
    }

    public function test_provider_registers_with_a_pending_profile(): void
    {
        Notification::fake();
        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->for($category)->create();

        $response = $this->postJson(route('auth.register.provider'), [
            'name' => 'خالد يوسف',
            'email' => 'hotel@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'business_name' => 'فندق الياسمين',
            'description' => 'فندق في وسط دمشق.',
            'main_category_id' => $category->id,
            'sub_category_ids' => [$subCategory->id],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'provider')
            ->assertJsonPath('data.provider.account_status', 'pending')
            ->assertJsonPath('data.provider.sub_category_ids', [$subCategory->id]);

        $this->assertDatabaseHas('provider_profiles', [
            'business_name' => 'فندق الياسمين',
            'main_category_id' => $category->id,
            'account_status' => 'pending',
        ]);
    }

    public function test_provider_sub_categories_must_belong_to_the_main_category(): void
    {
        $category = Category::factory()->create();
        $otherSubCategory = SubCategory::factory()->create();

        $this->postJson(route('auth.register.provider'), [
            'name' => 'خالد يوسف',
            'email' => 'hotel@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'business_name' => 'فندق الياسمين',
            'description' => 'فندق في وسط دمشق.',
            'main_category_id' => $category->id,
            'sub_category_ids' => [$otherSubCategory->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('sub_category_ids.0');

        $this->assertDatabaseMissing('users', ['email' => 'hotel@example.com']);
    }
}
