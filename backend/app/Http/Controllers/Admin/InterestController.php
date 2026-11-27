<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InterestRequest;
use App\Http\Resources\InterestResource;
use App\Models\Interest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InterestController extends Controller
{
    /**
     * List all interests, including inactive ones.
     */
    public function index(): AnonymousResourceCollection
    {
        return InterestResource::collection(Interest::orderBy('id')->get());
    }

    /**
     * Create an interest.
     */
    public function store(InterestRequest $request): JsonResponse
    {
        return InterestResource::make(Interest::create($request->validated()))->response()->setStatusCode(201);
    }

    /**
     * Update an interest. Interests are never deleted, only deactivated, to keep users' answers and place tags.
     */
    public function update(InterestRequest $request, Interest $interest): InterestResource
    {
        $interest->update($request->validated());

        return InterestResource::make($interest);
    }
}
