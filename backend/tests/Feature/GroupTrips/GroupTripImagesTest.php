<?php

namespace Tests\Feature\GroupTrips;

use App\Models\Category;
use App\Models\GroupTrip;
use App\Models\GroupTripImage;
use App\Models\ProviderProfile;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GroupTripImageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GroupTripImagesTest extends TestCase
{
    use RefreshDatabase;

    private function trip(): GroupTrip
    {
        $office = ProviderProfile::factory()->create(['main_category_id' => Category::factory()->create(['offers_group_trips' => true])]);

        return GroupTrip::factory()->create(['provider_id' => $office->id]);
    }

    private function upload(GroupTrip $trip, ?UploadedFile $file = null)
    {
        return $this->actingAs($trip->provider->user)
            ->postJson(route('provider.group-trips.images.store', $trip), ['image' => $file ?? UploadedFile::fake()->image('photo.jpg', 400, 400)]);
    }

    public function test_office_adds_orders_and_removes_photos_that_everyone_sees(): void
    {
        $trip = $this->trip();
        $this->upload($trip)->assertOk()->assertJsonCount(1, 'data.images');
        $this->upload($trip)->assertOk()->assertJsonCount(2, 'data.images');
        [$first, $second] = $trip->images()->get();
        Storage::disk('uploads')->assertExists($first->path);

        $this->actingAs($trip->provider->user)
            ->putJson(route('provider.group-trips.images.order', $trip), ['image_ids' => [$second->id, $first->id]])
            ->assertOk()
            ->assertJsonPath('data.images.0.id', $second->id);

        $this->getJson(route('group-trips.show', $trip))->assertOk()->assertJsonPath('data.images.0.id', $second->id);
        $this->getJson(route('group-trips.index'))->assertOk()->assertJsonPath('data.0.images.0.url', Storage::disk('uploads')->url($second->path));

        $this->actingAs($trip->provider->user)
            ->deleteJson(route('provider.group-trips.images.destroy', [$trip, $first->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data.images');
        Storage::disk('uploads')->assertMissing($first->path);
    }

    public function test_uploads_are_checked_and_limited(): void
    {
        $trip = $this->trip();
        $this->upload($trip, UploadedFile::fake()->create('notes.jpg', 10, 'text/plain'))->assertUnprocessable()->assertJsonValidationErrors('image');

        foreach (range(0, 9) as $order) {
            $trip->images()->create(['path' => "group-trips/{$trip->id}/{$order}.jpg", 'sort_order' => $order]);
        }

        $this->upload($trip)->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->actingAs($trip->provider->user)
            ->putJson(route('provider.group-trips.images.order', $trip), ['image_ids' => [$trip->images()->first()->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_ids');
    }

    public function test_an_office_cannot_touch_the_photos_of_another(): void
    {
        $trip = $this->trip();
        $image = $trip->images()->create(['path' => 'group-trips/x.jpg', 'sort_order' => 0]);
        $other = $this->trip();

        $this->actingAs($other->provider->user);
        $this->postJson(route('provider.group-trips.images.store', $trip), ['image' => UploadedFile::fake()->image('photo.jpg', 400, 400)])->assertNotFound();
        $this->putJson(route('provider.group-trips.images.order', $trip), ['image_ids' => [$image->id]])->assertNotFound();
        $this->deleteJson(route('provider.group-trips.images.destroy', [$trip, $image->id]))->assertNotFound();
        $this->deleteJson(route('provider.group-trips.images.destroy', [$other, $image->id]))->assertNotFound();
        $this->assertModelExists($image);
    }

    public function test_deleting_a_trip_removes_its_photo_files(): void
    {
        $trip = $this->trip();
        $this->upload($trip)->assertOk();
        $path = $trip->images()->sole()->path;

        $this->actingAs($trip->provider->user)->deleteJson(route('provider.group-trips.destroy', $trip))->assertNoContent();

        Storage::disk('uploads')->assertMissing($path);
        $this->assertDatabaseCount('group_trip_images', 0);
    }

    public function test_demo_trips_have_credited_photos_added_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $count = GroupTripImage::count();

        $this->assertSame(0, GroupTrip::doesntHave('images')->count());
        $this->assertSame(0, GroupTripImage::whereNull('author')->orWhereNull('license')->count());
        GroupTripImage::all()->each(fn (GroupTripImage $image) => Storage::disk('uploads')->assertExists($image->path));

        $this->seed(GroupTripImageSeeder::class);
        $this->assertDatabaseCount('group_trip_images', $count);
    }
}
