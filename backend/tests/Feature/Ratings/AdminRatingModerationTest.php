<?php

namespace Tests\Feature\Ratings;

use App\Models\ProviderProfile;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use App\Services\RatingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRatingModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Service $service;

    private Rating $rating;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->service = Service::factory()->create();
        $ratings = app(RatingService::class);
        $ratings->save(User::factory()->tourist()->create(), $this->service, ['stars' => 2]);
        $this->rating = $ratings->save(User::factory()->tourist()->create(), $this->service, ['stars' => 5, 'comment' => 'كلام مسيء']);
    }

    public function test_only_admins_can_hide_or_restore(): void
    {
        $others = [
            $this->rating->user,
            $this->service->provider->user,
            User::factory()->tourist()->create(),
        ];

        foreach ($others as $user) {
            $this->actingAs($user)->patchJson(route('admin.ratings.hide', $this->rating))->assertForbidden();
            $this->actingAs($user)->patchJson(route('admin.ratings.restore', $this->rating))->assertForbidden();
            $this->actingAs($user)->getJson(route('admin.ratings.index'))->assertForbidden();
        }

        $this->assertNull($this->rating->fresh()->hidden_at);
    }

    public function test_hiding_removes_the_comment_for_others_but_keeps_the_stars(): void
    {
        $this->actingAs($this->admin)->patchJson(route('admin.ratings.hide', $this->rating))
            ->assertOk()
            ->assertJsonPath('data.is_hidden', true)
            ->assertJsonPath('data.comment', 'كلام مسيء')
            ->assertJsonPath('data.hidden_by_name', $this->admin->name);

        $public = $this->getJson(route('services.ratings.index', $this->service))->assertOk();
        $provider = $this->actingAs($this->service->provider->user)->getJson(route('provider.ratings.index'))->assertOk();

        foreach ([$public, $provider] as $response) {
            $this->assertStringNotContainsString('كلام مسيء', json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        }

        $this->assertSame(['3.50', 2], [$this->service->fresh()->avg_rating, $this->service->fresh()->ratings_count]);
        $this->getJson(route('services.show', $this->service))->assertJsonPath('data.avg_rating', '3.50');
    }

    public function test_the_author_still_sees_the_hidden_comment(): void
    {
        $this->hide();

        $this->actingAs($this->rating->user)->getJson(route('services.my-rating.show', $this->service))
            ->assertJsonPath('data.comment', 'كلام مسيء')
            ->assertJsonPath('data.hidden_by_admin', true);
    }

    public function test_a_hidden_comment_cannot_be_edited(): void
    {
        $this->hide();

        foreach (['تعليق جديد', null, ''] as $comment) {
            $this->actingAs($this->rating->user)->putJson(route('services.my-rating.update', $this->service), ['stars' => 4, 'comment' => $comment])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['comment' => 'أخفى المدير تعليقك']);
        }

        $rating = $this->rating->fresh();
        $this->assertSame(['كلام مسيء', 5], [$rating->comment, $rating->stars]);
        $this->assertNotNull($rating->hidden_at);
    }

    public function test_the_stars_of_a_hidden_rating_can_still_change(): void
    {
        $this->hide();

        $this->actingAs($this->rating->user)->putJson(route('services.my-rating.update', $this->service), ['stars' => 4])
            ->assertOk()
            ->assertJsonPath('data.stars', 4)
            ->assertJsonPath('data.comment', 'كلام مسيء')
            ->assertJsonPath('data.hidden_by_admin', true);
        $this->actingAs($this->rating->user)->putJson(route('services.my-rating.update', $this->service), ['stars' => 2, 'comment' => 'كلام مسيء'])
            ->assertOk()
            ->assertJsonPath('data.hidden_by_admin', true);

        $this->assertSame(['2.00', 2], [$this->service->fresh()->avg_rating, $this->service->fresh()->ratings_count]);
        $this->assertStringNotContainsString('كلام مسيء', json_encode($this->getJson(route('services.ratings.index', $this->service))->json(), JSON_UNESCAPED_UNICODE));
    }

    public function test_a_rating_with_a_hidden_comment_cannot_be_deleted(): void
    {
        $this->hide();

        $this->actingAs($this->rating->user)->deleteJson(route('services.my-rating.destroy', $this->service))->assertConflict();

        $this->assertModelExists($this->rating);
        $this->assertSame(2, $this->service->fresh()->ratings_count);
    }

    public function test_restoring_allows_editing_and_deleting_again(): void
    {
        $this->hide();
        $this->actingAs($this->admin)->patchJson(route('admin.ratings.restore', $this->rating))->assertOk();

        $this->actingAs($this->rating->user)->putJson(route('services.my-rating.update', $this->service), ['stars' => 3, 'comment' => 'تعليق مهذّب'])
            ->assertOk()
            ->assertJsonPath('data.comment', 'تعليق مهذّب')
            ->assertJsonPath('data.hidden_by_admin', false);
        $this->actingAs($this->rating->user)->deleteJson(route('services.my-rating.destroy', $this->service))->assertNoContent();

        $this->assertModelMissing($this->rating);
        $this->assertSame(1, $this->service->fresh()->ratings_count);
    }

    public function test_restoring_shows_the_comment_again(): void
    {
        $this->actingAs($this->admin)->patchJson(route('admin.ratings.hide', $this->rating))->assertOk();
        $this->actingAs($this->admin)->patchJson(route('admin.ratings.restore', $this->rating))
            ->assertOk()
            ->assertJsonPath('data.is_hidden', false);

        $this->getJson(route('services.ratings.index', $this->service))->assertJsonPath('data.0.comment', 'كلام مسيء');
        $this->assertNull($this->rating->fresh()->hidden_by);
        $this->assertSame(2, $this->service->fresh()->ratings_count);
    }

    public function test_a_rating_without_a_comment_cannot_be_hidden(): void
    {
        $silent = Rating::where('stars', 2)->sole();

        $this->actingAs($this->admin)->patchJson(route('admin.ratings.hide', $silent))->assertConflict();
    }

    public function test_the_admin_list_filters_by_hidden_and_shows_the_author_and_target(): void
    {
        $visible = Rating::factory()->forService(Service::factory()->for(ProviderProfile::factory(), 'provider')->create())
            ->create(['comment' => 'جيد']);
        $this->actingAs($this->admin)->patchJson(route('admin.ratings.hide', $this->rating))->assertOk();

        $this->actingAs($this->admin)->getJson(route('admin.ratings.index', ['hidden' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->rating->id)
            ->assertJsonPath('data.0.user.name', $this->rating->user->name)
            ->assertJsonPath('data.0.target.type', 'service')
            ->assertJsonPath('data.0.target.name', $this->service->name);

        $this->actingAs($this->admin)->getJson(route('admin.ratings.index', ['hidden' => 0]))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id);

        $this->actingAs($this->admin)->getJson(route('admin.ratings.index'))->assertJsonCount(2, 'data');
    }

    private function hide(): void
    {
        $this->actingAs($this->admin)->patchJson(route('admin.ratings.hide', $this->rating))->assertOk();
    }
}
