<?php

namespace Tests\Feature\Places;

use App\Models\PlaceImage;
use App\Models\PublicPlace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PlaceImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private PublicPlace $place;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->place = PublicPlace::factory()->create(['main_image' => null]);
    }

    /**
     * @return array<string, mixed>
     */
    private function credits(array $overrides = []): array
    {
        return ['author' => 'Smart Journey team', 'license' => 'CC BY 4.0', 'license_url' => null, 'source_url' => null, ...$overrides];
    }

    private function upload(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->admin)->postJson(route('admin.places.images.store', $this->place), [
            'image' => UploadedFile::fake()->image('photo.jpg', 600, 400),
            ...$this->credits($overrides),
        ]);
    }

    public function test_team_photo_is_uploaded_without_a_source_and_becomes_the_main_image(): void
    {
        $this->upload()
            ->assertOk()
            ->assertJsonPath('data.images.0.author', 'Smart Journey team')
            ->assertJsonPath('data.images.0.source_url', null);

        $image = $this->place->images()->sole();
        Storage::disk('uploads')->assertExists($image->path);
        $this->assertSame($image->path, $this->place->fresh()->main_image);
    }

    public function test_author_and_license_are_required_and_links_must_be_urls(): void
    {
        $this->upload(['author' => '', 'license' => '', 'source_url' => 'wikimedia'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['author', 'license', 'source_url']);

        $this->assertSame(0, $this->place->images()->count());
    }

    public function test_uploads_follow_the_image_rules_and_the_gallery_limit(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.places.images.store', $this->place), ['image' => UploadedFile::fake()->image('a.gif', 400, 400), ...$this->credits()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        foreach (range(1, 10) as $order) {
            PlaceImage::create(['place_id' => $this->place->id, 'path' => "places/p/{$order}.jpg", ...$this->credits(), 'sort_order' => $order]);
        }

        $this->upload()->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    public function test_admin_edits_credits(): void
    {
        $this->upload();
        $image = $this->place->images()->sole();

        $this->actingAs($this->admin)
            ->putJson(route('admin.place-images.update', $image), $this->credits([
                'author' => 'Bernard Gagnon',
                'license' => 'CC BY-SA 3.0',
                'source_url' => 'https://commons.wikimedia.org/wiki/File:x.jpg',
            ]))
            ->assertOk()
            ->assertJsonPath('data.images.0.author', 'Bernard Gagnon');
    }

    public function test_admin_picks_the_main_image_and_reorders_the_gallery(): void
    {
        $this->upload();
        $this->upload();
        [$first, $second] = $this->place->images()->get();

        $this->actingAs($this->admin)
            ->putJson(route('admin.places.main-image.update', $this->place), ['image_id' => $second->id])
            ->assertOk()
            ->assertJsonPath('data.main_image_url', Storage::disk('uploads')->url($second->path));

        $this->actingAs($this->admin)
            ->putJson(route('admin.places.images.order', $this->place), ['image_ids' => [$second->id, $first->id]])
            ->assertOk()
            ->assertJsonPath('data.images.0.id', $second->id);

        $this->actingAs($this->admin)
            ->putJson(route('admin.places.images.order', $this->place), ['image_ids' => [$first->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_ids');
    }

    public function test_main_image_must_belong_to_the_place(): void
    {
        $other = PlaceImage::create(['place_id' => PublicPlace::factory()->create()->id, 'path' => 'places/o/1.jpg', ...$this->credits(), 'sort_order' => 0]);

        $this->actingAs($this->admin)
            ->putJson(route('admin.places.main-image.update', $this->place), ['image_id' => $other->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_id');
    }

    public function test_deleting_the_main_image_promotes_the_next_one_and_removes_the_file(): void
    {
        $this->upload();
        $this->upload();
        [$first, $second] = $this->place->images()->get();

        $this->actingAs($this->admin)->deleteJson(route('admin.place-images.destroy', $first))
            ->assertOk()
            ->assertJsonCount(1, 'data.images');

        Storage::disk('uploads')->assertMissing($first->path);
        $this->assertSame($second->path, $this->place->fresh()->main_image);

        $this->actingAs($this->admin)->deleteJson(route('admin.place-images.destroy', $second))->assertOk();
        $this->assertNull($this->place->fresh()->main_image);
    }

    public function test_non_admins_cannot_manage_place_images(): void
    {
        $this->actingAs(User::factory()->tourist()->create())
            ->postJson(route('admin.places.images.store', $this->place), ['image' => UploadedFile::fake()->image('a.jpg', 400, 400), ...$this->credits()])
            ->assertForbidden();
    }
}
