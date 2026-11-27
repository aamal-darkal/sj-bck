<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexProvidersRequest;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProviderController extends Controller
{
    /**
     * List provider accounts by review status, pending by default, oldest first.
     */
    public function index(IndexProvidersRequest $request): AnonymousResourceCollection
    {
        $providers = ProviderProfile::query()
            ->with(['user', 'mainCategory', 'subCategories'])
            ->where('account_status', $request->validated('account_status') ?? 'pending')
            ->oldest('id')
            ->paginate(20);

        return ProviderProfileResource::collection($providers);
    }
}
