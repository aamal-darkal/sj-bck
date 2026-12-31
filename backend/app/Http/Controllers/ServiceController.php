<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexServicesRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public service search for tourists: visible services of approved providers.
 */
class ServiceController extends Controller
{
    public function index(IndexServicesRequest $request): AnonymousResourceCollection
    {
        $near = $request->nearPoint();

        $services = Service::query()
            ->publiclyVisible()
            ->with(['template', 'provider.integration', 'bookingConfig'])
            ->when($request->validated('category_id'), fn (Builder $query, int $id) => $query->whereHas('template', fn (Builder $template) => $template->where('category_id', $id)))
            ->when($request->validated('sub_category_id'), fn (Builder $query, int $id) => $query->whereHas('template', fn (Builder $template) => $template->where('sub_category_id', $id)))
            ->when($request->boolean('bookable'), fn (Builder $query) => $query->bookable())
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('services.name', "%{$search}%")
                    ->orWhereHas('provider', fn (Builder $provider) => $provider->whereLike('business_name', "%{$search}%"))
            ))
            ->when($near, fn (Builder $query) => $query->near($near[0], $near[1], $request->radiusKm()))
            ->when(! $near, fn (Builder $query) => $query->orderByDesc('avg_rating')->orderBy('services.name'))
            ->paginate(20)
            ->withQueryString();

        return ServiceResource::collection($services);
    }

    /**
     * A publicly visible service with its template field values and its provider's public details.
     */
    public function show(Service $service): ServiceResource
    {
        abort_unless($service->isPubliclyVisible(), 404);

        $service->load([
            'template.fields', 'provider.integration', 'bookingConfig', 'fieldValues', 'interests', 'treatmentPhases',
            'provider.contacts' => fn ($query) => $query->where('is_public', true)->orderByDesc('is_primary')->orderBy('id'),
            'provider.workingHours' => fn ($query) => $query->orderBy('day_of_week')->orderBy('opens_at'),
            'provider.images',
        ]);

        return ServiceResource::make($service);
    }
}
