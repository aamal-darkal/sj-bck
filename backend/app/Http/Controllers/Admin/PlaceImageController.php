<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlaceGalleryRequest;
use App\Http\Requests\Admin\PlaceImageRequest;
use App\Http\Resources\PlaceResource;
use App\Models\PlaceImage;
use App\Models\PublicPlace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A place's credited gallery. The main image is one of the gallery images.
 */
class PlaceImageController extends Controller
{
    /**
     * Add an image at the end of the gallery; the first image also becomes the main image.
     */
    public function store(PlaceImageRequest $request, PublicPlace $place): PlaceResource
    {
        $path = $request->file('image')->store("places/{$place->id}", 'uploads');

        $place->images()->create([
            ...$request->safe()->except('image'),
            'path' => $path,
            'sort_order' => ($place->images()->max('sort_order') ?? -1) + 1,
        ]);

        if ($place->main_image === null) {
            $place->update(['main_image' => $path]);
        }

        return PlaceResource::make(PlaceController::loadDetails($place));
    }

    /**
     * Edit an image's credits.
     */
    public function update(PlaceImageRequest $request, PlaceImage $placeImage): PlaceResource
    {
        $placeImage->update($request->validated());

        return PlaceResource::make(PlaceController::loadDetails($placeImage->place));
    }

    /**
     * Delete an image and its file; if it was the main image, the next gallery image takes its place.
     */
    public function destroy(PlaceImage $placeImage): PlaceResource
    {
        $place = $placeImage->place;

        DB::transaction(function () use ($place, $placeImage): void {
            $placeImage->delete();

            if ($place->main_image === $placeImage->path) {
                $place->update(['main_image' => $place->images()->value('path')]);
            }
        });

        Storage::disk('uploads')->delete($placeImage->path);

        return PlaceResource::make(PlaceController::loadDetails($place));
    }

    public function order(PlaceGalleryRequest $request, PublicPlace $place): PlaceResource
    {
        DB::transaction(function () use ($request, $place): void {
            foreach ($request->validated('image_ids') as $position => $imageId) {
                $place->images()->whereKey($imageId)->update(['sort_order' => $position]);
            }
        });

        return PlaceResource::make(PlaceController::loadDetails($place));
    }

    public function main(PlaceGalleryRequest $request, PublicPlace $place): PlaceResource
    {
        $place->update(['main_image' => $place->images()->findOrFail($request->validated('image_id'))->path]);

        return PlaceResource::make(PlaceController::loadDetails($place));
    }
}
