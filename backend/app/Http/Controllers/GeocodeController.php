<?php

namespace App\Http\Controllers;

use App\Http\Requests\GeocodeRequest;
use App\Services\Geocoding\Geocoder;
use Illuminate\Http\JsonResponse;

/**
 * Place-name search for the admin and provider map pickers. A busy or unreachable geocoder answers with an empty list
 * and a status, so the page can fall back to tapping the map.
 */
class GeocodeController extends Controller
{
    public function __invoke(GeocodeRequest $request, Geocoder $geocoder): JsonResponse
    {
        $found = $geocoder->search(trim($request->validated('q')));

        return response()->json(['data' => $found['results'], 'meta' => ['status' => $found['status']]]);
    }
}
