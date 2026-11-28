<?php

namespace App\Http\Controllers\Ratings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ratings\RatingRequest;
use App\Http\Resources\OwnRatingResource;
use App\Http\Resources\RatingResource;
use App\Models\Rating;
use App\Models\Service;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ServiceRatingController extends Controller
{
    /**
     * Ratings of a publicly visible service, newest first.
     */
    public function index(Service $service): AnonymousResourceCollection
    {
        abort_unless($service->isPubliclyVisible(), 404);

        return RatingResource::collection($service->ratings()->with('user')->latest('id')->paginate(20));
    }

    /**
     * The tourist's own rating, or null; still readable after the service is hidden.
     */
    public function show(Request $request, Service $service): JsonResponse|OwnRatingResource
    {
        $rating = $this->ownRating($request, $service);

        return $rating ? OwnRatingResource::make($rating) : response()->json(['data' => null]);
    }

    public function update(RatingRequest $request, Service $service, RatingService $ratings): OwnRatingResource
    {
        abort_unless($service->isPubliclyVisible(), 404);

        return OwnRatingResource::make($ratings->save($request->user(), $service, $request->validated()));
    }

    /**
     * Deleting works even after the service is hidden.
     */
    public function destroy(Request $request, Service $service, RatingService $ratings): Response
    {
        $ratings->delete($this->ownRating($request, $service) ?? abort(404));

        return response()->noContent();
    }

    private function ownRating(Request $request, Service $service): ?Rating
    {
        return $service->ratings()->where('user_id', $request->user()->id)->first();
    }
}
