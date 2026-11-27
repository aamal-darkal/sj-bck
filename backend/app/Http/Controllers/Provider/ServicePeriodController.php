<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\ServicePeriodRequest;
use App\Http\Resources\ServicePeriodResource;
use App\Models\Service;
use App\Models\ServicePeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ServicePeriodController extends Controller
{
    public function store(ServicePeriodRequest $request, Service $service): JsonResponse
    {
        $period = $service->periods()->create($request->validated());

        return ServicePeriodResource::make($period)->response()->setStatusCode(201);
    }

    public function update(ServicePeriodRequest $request, ServicePeriod $period): ServicePeriodResource
    {
        $period->update($request->validated());

        return ServicePeriodResource::make($period);
    }

    public function destroy(ServicePeriod $period): Response
    {
        Gate::authorize('manage', $period->service);

        $period->delete();

        return response()->noContent();
    }
}
