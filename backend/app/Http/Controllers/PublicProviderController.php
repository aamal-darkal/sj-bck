<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexProvidersRequest;
use App\Http\Resources\ProviderCardResource;
use App\Models\ProviderProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The providers tourists can browse: approved, active and with at least one visible service.
 */
class PublicProviderController extends Controller
{
    public function index(IndexProvidersRequest $request): AnonymousResourceCollection
    {
        $providers = ProviderProfile::query()
            ->browsable()
            ->with(['mainCategory', 'governorate'])
            ->matching($request->validated())
            ->when($request->validated('governorate_id'), fn (Builder $query, int $id) => $query->where(
                fn (Builder $query) => $query->where('governorate_id', $id)
                    ->orWhereHas('visibleServices', fn (Builder $query) => $query->where('governorate_id', $id))
            ))
            ->orderByDesc('avg_rating')
            ->orderBy('business_name')
            ->paginate(20)
            ->withQueryString();

        return ProviderCardResource::collection($providers);
    }

    /**
     * A provider with its public details and visible services.
     */
    public function show(int $provider): ProviderCardResource
    {
        return ProviderCardResource::make(ProviderProfile::query()
            ->browsable()
            ->with([
                'mainCategory', 'governorate', 'images',
                'visibleServices' => fn ($query) => $query->with(['template', 'governorate'])->orderByDesc('avg_rating')->orderBy('name'),
                'contacts' => fn ($query) => $query->where('is_public', true)->orderByDesc('is_primary')->orderBy('id'),
                'workingHours' => fn ($query) => $query->orderBy('day_of_week')->orderBy('opens_at'),
            ])
            ->findOrFail($provider));
    }
}
