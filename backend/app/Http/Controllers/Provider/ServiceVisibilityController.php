<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\ServiceVisibilityRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;

class ServiceVisibilityController extends Controller
{
    /**
     * Hide a service from tourists or show it again.
     */
    public function update(ServiceVisibilityRequest $request, Service $service): ServiceResource
    {
        $service->update(['is_visible' => $request->validated('is_visible')]);

        return ServiceResource::make($service->load('template'));
    }
}
