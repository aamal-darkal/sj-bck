<?php

namespace Tests\Feature;

use App\Models\PlaceImage;
use App\Models\ProviderImage;
use App\Models\PublicPlace;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_image_is_copied_to_the_uploads_disk_with_its_credits(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('place_images', 139);

        foreach (PlaceImage::all() as $image) {
            Storage::disk('uploads')->assertExists($image->path);
            $this->assertMatchesRegularExpression('#^places/[a-z0-9-]+/\d+\.jpg$#', $image->path);
            $this->assertNotSame('', $image->author);
            $this->assertStringStartsWith('https://commons.wikimedia.org/wiki/File:', $image->source_url);

            if ($image->license === 'Public domain') {
                $this->assertNull($image->license_url);
            } else {
                $this->assertStringStartsWith('https://creativecommons.org/', $image->license_url);
            }
        }
    }

    public function test_main_image_is_the_first_image_of_each_place(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (PublicPlace::with('images')->get() as $place) {
            $this->assertSame($place->images->first()?->path, $place->main_image, $place->name);
        }
    }

    public function test_folder_names_come_from_the_places_data_file(): void
    {
        $this->seed(DatabaseSeeder::class);

        $place = PublicPlace::where('name', 'قلعة الحصن')->sole();

        $this->assertSame('places/krak-des-chevaliers/1.jpg', $place->main_image);
        $this->assertSame(public_path('uploads'), config('filesystems.disks.uploads.root'));
        $this->assertSame(rtrim(config('app.url'), '/').'/uploads', config('filesystems.disks.uploads.url'));
    }

    public function test_seeding_again_keeps_an_edited_main_image_and_adds_no_rows(): void
    {
        $this->seed(DatabaseSeeder::class);
        $place = PublicPlace::where('name', 'قلعة حلب')->sole();
        $place->update(['main_image' => 'places/aleppo-citadel/2.jpg']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('places/aleppo-citadel/2.jpg', $place->refresh()->main_image);
        $this->assertDatabaseCount('place_images', 139);
    }

    public function test_provider_images_are_deleted_with_their_provider(): void
    {
        $image = ProviderImage::factory()->create();

        $image->provider->delete();

        $this->assertModelMissing($image);
    }
}
