<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Services\ServiceFieldValueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ServiceController extends Controller
{
    public function __construct(private ServiceFieldValueService $fieldValues) {}

    /**
     * The signed-in provider's services.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $services = $request->user()->providerProfile->services()
            ->withUsage()
            ->with(['template', 'bookingConfig', 'provider.integration'])
            ->orderBy('name')
            ->get();

        return ServiceResource::collection($services);
    }

    public function show(Service $service): ServiceResource
    {
        Gate::authorize('manage', $service);

        return ServiceResource::make($this->loadDetails($service));
    }

    public function store(ServiceRequest $request): JsonResponse
    {
        $service = DB::transaction(function () use ($request): Service {
            $profile = $request->user()->providerProfile;
            $service = $profile->services()->create([
                ...$this->attributes($request),
                'governorate_id' => $request->validated('governorate_id') ?? $profile->governorate_id,
                'template_id' => $request->validated('template_id'),
                'is_visible' => true,
            ]);

            $this->saveRelations($service, $request);

            return $service;
        });

        return ServiceResource::make($this->loadDetails($service))->response()->setStatusCode(201);
    }

    public function update(ServiceRequest $request, Service $service): ServiceResource
    {
        DB::transaction(function () use ($request, $service): void {
            $service->update($this->attributes($request));
            $this->saveRelations($service, $request);
        });

        return ServiceResource::make($this->loadDetails($service->fresh()));
    }

    /**
     * Delete a service that has never been used; a used service can only be hidden.
     */
    public function destroy(Service $service): Response
    {
        Gate::authorize('manage', $service);

        abort_if($service->isInUse(), 409, 'لا يمكن حذف الخدمة لأن لها حجوزات أو تقييمات أو شكاوى أو تظهر في خطط رحلات. يمكنك إخفاؤها بدلاً من ذلك.');

        $service->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ServiceRequest $request): array
    {
        return $request->safe()->only(['name', 'price', 'pricing_unit', 'governorate_id', 'latitude', 'longitude', 'estimated_duration_minutes', 'activity_level']);
    }

    private function saveRelations(Service $service, ServiceRequest $request): void
    {
        $service->interests()->sync($request->validated('interest_ids', []));
        $this->fieldValues->sync($service->load('template.fields'), $request->validated('values', []));

        if ($phases = $request->validated('treatment_phases')) {
            $service->replaceTreatmentPhases($phases);
        }
    }

    private function loadDetails(Service $service): Service
    {
        $service->setAttribute('is_in_use', $service->isInUse());

        return $service->load([
            'template.fields',
            'fieldValues',
            'interests',
            'treatmentPhases',
            'periods' => fn ($query) => $query->orderBy('kind')->orderBy('day_of_week')->orderBy('start_date')->orderBy('start_time'),
        ]);
    }
}
