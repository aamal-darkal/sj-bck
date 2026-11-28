<?php

namespace Tests\Feature\Admin;

use App\Models\Complaint;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OwnContentModerationTest extends TestCase
{
    use RefreshDatabase;

    private const OWN_RATING = 'لا يمكنك مراجعة تعليق على تقييم كتبته بنفسك؛ يراجعه مدير آخر.';

    private const OWN_COMPLAINT = 'لا يمكنك معالجة شكوى قدّمتها بنفسك؛ يعالجها مدير آخر.';

    public function test_an_admin_cannot_hide_the_comment_of_their_own_rating(): void
    {
        $admin = User::factory()->admin()->create();
        $rating = Rating::factory()->for($admin)->create(['comment' => 'تعليقي']);

        $this->actingAs($admin)->patchJson(route('admin.ratings.hide', $rating))
            ->assertForbidden()
            ->assertJsonPath('message', self::OWN_RATING);

        $this->assertNull($rating->fresh()->hidden_at);
    }

    public function test_an_admin_cannot_restore_the_comment_of_their_own_rating(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $rating = Rating::factory()->for($admin)->create(['comment' => 'تعليقي']);
        $this->actingAs($other)->patchJson(route('admin.ratings.hide', $rating))->assertOk();

        $this->actingAs($admin)->patchJson(route('admin.ratings.restore', $rating))
            ->assertForbidden()
            ->assertJsonPath('message', self::OWN_RATING);

        $this->assertNotNull($rating->fresh()->hidden_at);
    }

    public function test_another_admin_moderates_that_rating(): void
    {
        $author = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $rating = Rating::factory()->for($author)->create(['comment' => 'تعليق']);

        $this->actingAs($other)->patchJson(route('admin.ratings.hide', $rating))->assertOk();
        $this->actingAs($other)->patchJson(route('admin.ratings.restore', $rating))->assertOk();
    }

    public function test_an_admin_cannot_resolve_or_reject_their_own_complaint(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $complaint = Complaint::factory()->for($admin)->create();

        foreach ([['status' => 'resolved'], ['status' => 'rejected', 'admin_note' => 'ملاحظة']] as $change) {
            $this->actingAs($admin)->patchJson(route('admin.complaints.update', $complaint), $change)
                ->assertForbidden()
                ->assertJsonPath('message', self::OWN_COMPLAINT);
        }

        $complaint->refresh();
        $this->assertSame('open', $complaint->status);
        $this->assertNull($complaint->admin_note);
        $this->assertNull($complaint->handled_by);
        Notification::assertNothingSent();
    }

    public function test_an_admin_can_still_read_their_own_complaint_and_another_admin_handles_it(): void
    {
        Notification::fake();
        $author = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $complaint = Complaint::factory()->for($author)->create();

        $this->actingAs($author)->getJson(route('admin.complaints.show', $complaint))->assertOk();
        $this->actingAs($other)->patchJson(route('admin.complaints.update', $complaint), ['status' => 'resolved'])->assertOk();

        $this->assertSame($other->id, $complaint->fresh()->handled_by);
    }
}
