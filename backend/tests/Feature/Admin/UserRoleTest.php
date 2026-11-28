<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Plan;
use App\Models\ProviderProfile;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $main;

    protected function setUp(): void
    {
        parent::setUp();

        $this->main = User::factory()->mainAdmin()->create();
    }

    public function test_the_main_admin_promotes_a_tourist_who_keeps_their_data(): void
    {
        $tourist = User::factory()->tourist()->create();
        $tourist->createToken('web');
        $plan = Plan::factory()->for($tourist)->create();
        $rating = Rating::factory()->for($tourist)->create();

        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $tourist), ['role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.is_main_admin', false);

        $tourist->refresh();
        $this->assertSame('admin', $tourist->role);
        $this->assertSame(0, $tourist->tokens()->count());
        $this->assertModelExists($plan);
        $this->assertModelExists($rating);

        $this->actingAs($tourist)->getJson(route('admin.users.index'))->assertOk();
        $this->actingAs($tourist)->getJson(route('plans.index'))->assertForbidden();
    }

    public function test_the_main_admin_removes_an_admin_who_goes_back_to_tourist(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->createToken('web');

        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $admin), ['role' => 'tourist'])
            ->assertOk()
            ->assertJsonPath('data.role', 'tourist');

        $admin->refresh();
        $this->assertSame('tourist', $admin->role);
        $this->assertSame('active', $admin->status);
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertSame(0, $admin->tokens()->count());

        $this->actingAs($admin)->getJson(route('plans.index'))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.users.index'))->assertForbidden();
    }

    public function test_an_ordinary_admin_cannot_promote_or_remove(): void
    {
        $admin = User::factory()->admin()->create();
        $tourist = User::factory()->tourist()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)->patchJson(route('admin.users.role.update', $tourist), ['role' => 'admin'])
            ->assertForbidden()
            ->assertJsonPath('message', 'فقط المدير الرئيسي يستطيع تغيير صلاحيات المدراء.');
        $this->actingAs($admin)->patchJson(route('admin.users.role.update', $otherAdmin), ['role' => 'tourist'])
            ->assertForbidden();

        $this->assertSame('tourist', $tourist->fresh()->role);
        $this->assertSame('admin', $otherAdmin->fresh()->role);
    }

    public function test_an_ordinary_admin_keeps_the_other_admin_permissions(): void
    {
        $admin = User::factory()->admin()->create();
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($admin)->patchJson(route('admin.users.status.update', $tourist), ['status' => 'blocked'])->assertOk();
        $this->actingAs($admin)->getJson(route('admin.complaints.index'))->assertOk();
    }

    public function test_nobody_can_touch_the_main_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $this->main), ['role' => 'tourist'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'لا يمكن تغيير صلاحية المدير الرئيسي.']);
        $this->actingAs($admin)->patchJson(route('admin.users.role.update', $this->main), ['role' => 'tourist'])
            ->assertForbidden();
        $this->actingAs($this->main)->patchJson(route('admin.users.status.update', $this->main), ['status' => 'blocked'])
            ->assertForbidden();
        $this->actingAs($admin)->patchJson(route('admin.users.status.update', $this->main), ['status' => 'blocked'])
            ->assertForbidden();

        $this->assertTrue($this->main->fresh()->isMainAdmin());
        $this->assertSame('active', $this->main->fresh()->status);
    }

    public function test_block_and_unblock_of_admin_accounts_stay_refused(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->main)->patchJson(route('admin.users.status.update', $admin), ['status' => 'blocked'])
            ->assertForbidden();

        $this->assertSame('active', $admin->fresh()->status);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function promotionRefusals(): array
    {
        return [
            'already an admin' => ['admin', 'هذا الحساب مدير بالفعل.'],
            'provider' => ['provider', 'يمكن ترقية حسابات السياح فقط، لا حسابات المزوّدين.'],
            'blocked' => ['blocked', 'لا يمكن ترقية حساب محظور.'],
            'unverified' => ['unverified', 'لا يمكن ترقية حساب لم يؤكد بريده الإلكتروني.'],
        ];
    }

    #[DataProvider('promotionRefusals')]
    public function test_promotion_is_refused_for_the_wrong_accounts(string $kind, string $message): void
    {
        $user = match ($kind) {
            'admin' => User::factory()->admin()->create(),
            'provider' => ProviderProfile::factory()->create()->user,
            'blocked' => User::factory()->tourist()->create(['status' => 'blocked']),
            'unverified' => User::factory()->tourist()->unverified()->create(),
        };
        $role = $user->role;

        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $user), ['role' => 'admin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => $message]);

        $this->assertSame($role, $user->fresh()->role);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function activeStatuses(): array
    {
        return array_combine(Booking::ACTIVE, array_map(fn (string $status): array => [$status], Booking::ACTIVE));
    }

    #[DataProvider('activeStatuses')]
    public function test_promotion_is_refused_while_a_booking_is_active(string $status): void
    {
        $tourist = User::factory()->tourist()->create();
        Booking::factory()->for($tourist)->withStatus($status)->create(['start_date' => today(), 'end_date' => today()]);

        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $tourist), ['role' => 'admin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'لا يمكن ترقية سائح لديه حجز نشط، لأنه لن يستطيع إلغاءه بعد أن يصبح مديراً.']);
    }

    public function test_finished_or_past_bookings_do_not_block_promotion(): void
    {
        $tourist = User::factory()->tourist()->create();
        Booking::factory()->for($tourist)->withStatus('cancelled')->create();
        Booking::factory()->for($tourist)->withStatus('rejected')->create();
        Booking::factory()->for($tourist)->withStatus('failed')->create();
        Booking::factory()->for($tourist)->withStatus('confirmed')->create(['start_date' => today()->subDays(3), 'end_date' => today()->subDay()]);

        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $tourist), ['role' => 'admin'])->assertOk();
    }

    public function test_removal_is_refused_for_accounts_that_are_not_admins(): void
    {
        foreach ([User::factory()->tourist()->create(), ProviderProfile::factory()->create()->user] as $user) {
            $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $user), ['role' => 'tourist'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['role' => 'هذا الحساب ليس مديراً.']);
        }
    }

    public function test_the_role_must_be_admin_or_tourist(): void
    {
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $tourist), ['role' => 'provider'])
            ->assertJsonValidationErrors('role');
        $this->actingAs($this->main)->patchJson(route('admin.users.role.update', $tourist), [])
            ->assertJsonValidationErrors('role');
    }

    public function test_tourists_and_guests_cannot_reach_the_endpoint(): void
    {
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($tourist)->patchJson(route('admin.users.role.update', $tourist), ['role' => 'admin'])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->patchJson(route('admin.users.role.update', $tourist), ['role' => 'admin'])->assertUnauthorized();
    }
}
