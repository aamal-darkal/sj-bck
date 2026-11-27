<?php

namespace Tests\Feature\ProviderProfile;

use App\Models\ProviderImage;
use App\Models\ProviderProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');
    }

    private function image(string $name = 'photo.jpg', int $size = 400): UploadedFile
    {
        return UploadedFile::fake()->image($name, $size, $size);
    }

    public function test_main_image_upload_replaces_and_deletes_the_previous_file(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)->postJson(route('provider.main-image.store'), ['image' => $this->image()])->assertOk();
        $first = $profile->fresh()->main_image;
        Storage::disk('uploads')->assertExists($first);
        $this->assertStringStartsWith("providers/{$profile->id}/", $first);

        $this->actingAs($profile->user)->postJson(route('provider.main-image.store'), ['image' => $this->image('second.png')])
            ->assertOk()
            ->assertJsonPath('data.main_image_url', Storage::disk('uploads')->url($profile->fresh()->main_image));

        Storage::disk('uploads')->assertMissing($first);
    }

    public function test_main_image_can_be_removed(): void
    {
        $profile = ProviderProfile::factory()->create();
        $this->actingAs($profile->user)->postJson(route('provider.main-image.store'), ['image' => $this->image()]);
        $path = $profile->fresh()->main_image;

        $this->actingAs($profile->user)->deleteJson(route('provider.main-image.destroy'))
            ->assertOk()
            ->assertJsonPath('data.main_image_url', null);

        Storage::disk('uploads')->assertMissing($path);
    }

    public function test_uploads_must_be_real_images_of_allowed_type_size_and_dimensions(): void
    {
        $profile = ProviderProfile::factory()->create();
        $cases = [
            UploadedFile::fake()->create('notes.jpg', 10, 'text/plain'),
            UploadedFile::fake()->image('anim.gif', 400, 400),
            UploadedFile::fake()->image('tiny.jpg', 50, 50),
            UploadedFile::fake()->image('huge.jpg', 400, 400)->size(3000),
        ];

        foreach ($cases as $file) {
            $this->actingAs($profile->user)->postJson(route('provider.main-image.store'), ['image' => $file])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('image');
        }

        $this->assertNull($profile->fresh()->main_image);
    }

    public function test_gallery_images_are_added_in_order_and_limited_to_ten(): void
    {
        $profile = ProviderProfile::factory()->create();

        foreach (range(1, 10) as $number) {
            $this->actingAs($profile->user)->postJson(route('provider.images.store'), ['image' => $this->image("{$number}.jpg", 250)])->assertOk();
        }

        $this->actingAs($profile->user)->postJson(route('provider.images.store'), ['image' => $this->image()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertSame(range(0, 9), $profile->images()->pluck('sort_order')->all());
    }

    public function test_gallery_image_is_deleted_with_its_file(): void
    {
        $profile = ProviderProfile::factory()->create();
        $this->actingAs($profile->user)->postJson(route('provider.images.store'), ['image' => $this->image()]);
        $image = $profile->images()->sole();

        $this->actingAs($profile->user)->deleteJson(route('provider.images.destroy', $image->id))
            ->assertOk()
            ->assertJsonPath('data.images', []);

        Storage::disk('uploads')->assertMissing($image->path);
    }

    public function test_gallery_is_reordered_with_every_image(): void
    {
        $profile = ProviderProfile::factory()->create();
        [$first, $second] = collect(['a', 'b'])->map(fn (string $path, int $order) => $profile->images()->create(['path' => "providers/{$profile->id}/{$path}.jpg", 'sort_order' => $order]));

        $this->actingAs($profile->user)->putJson(route('provider.images.order'), ['image_ids' => [$second->id, $first->id]])
            ->assertOk()
            ->assertJsonPath('data.images.0.id', $second->id);

        $this->actingAs($profile->user)->putJson(route('provider.images.order'), ['image_ids' => [$first->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_ids');
    }

    public function test_providers_cannot_touch_other_providers_images(): void
    {
        $profile = ProviderProfile::factory()->create();
        $otherImage = ProviderImage::create(['provider_id' => ProviderProfile::factory()->create()->id, 'path' => 'providers/x/y.jpg', 'sort_order' => 0]);

        $this->actingAs($profile->user)->deleteJson(route('provider.images.destroy', $otherImage->id))->assertNotFound();
        $this->actingAs($profile->user)->putJson(route('provider.images.order'), ['image_ids' => [$otherImage->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_ids.0');

        $this->assertModelExists($otherImage);
    }

    public function test_pending_providers_upload_and_rejected_providers_cannot(): void
    {
        $pending = ProviderProfile::factory()->pending()->create();
        $rejected = ProviderProfile::factory()->rejected()->create();

        $this->actingAs($pending->user)->postJson(route('provider.images.store'), ['image' => $this->image()])->assertOk();

        $this->actingAs($rejected->user)->postJson(route('provider.main-image.store'), ['image' => $this->image()])->assertForbidden();
        $this->actingAs($rejected->user)->deleteJson(route('provider.main-image.destroy'))->assertForbidden();
    }
}
