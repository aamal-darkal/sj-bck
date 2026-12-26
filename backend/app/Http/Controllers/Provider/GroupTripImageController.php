<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\GroupTripImageOrderRequest;
use App\Http\Requests\Provider\GroupTripImageRequest;
use App\Http\Resources\GroupTripResource;
use App\Models\GroupTrip;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * The photos of the office's own trips.
 */
class GroupTripImageController extends Controller
{
    /**
     * Add a photo after the others.
     */
    public function store(GroupTripImageRequest $request, GroupTrip $trip): GroupTripResource
    {
        $trip->images()->create([
            'path' => $request->file('image')->store("group-trips/{$trip->id}", 'uploads'),
            'sort_order' => ($trip->images()->max('sort_order') ?? -1) + 1,
        ]);

        return $this->detailed($trip);
    }

    public function order(GroupTripImageOrderRequest $request, GroupTrip $trip): GroupTripResource
    {
        DB::transaction(function () use ($request, $trip): void {
            foreach ($request->validated('image_ids') as $position => $imageId) {
                $trip->images()->whereKey($imageId)->update(['sort_order' => $position]);
            }
        });

        return $this->detailed($trip);
    }

    /**
     * Remove a photo and its file.
     */
    public function destroy(GroupTrip $trip, int $image): GroupTripResource
    {
        Gate::authorize('manage', $trip);

        $tripImage = $trip->images()->findOrFail($image);
        $tripImage->delete();
        Storage::disk('uploads')->delete($tripImage->path);

        return $this->detailed($trip);
    }

    private function detailed(GroupTrip $trip): GroupTripResource
    {
        return GroupTripResource::make(GroupTrip::query()->withSeats()->with('images')->findOrFail($trip->id));
    }
}
