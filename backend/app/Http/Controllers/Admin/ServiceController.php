<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexServicesRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ServiceController extends Controller
{
    /**
     * Services of all providers, newest first, filtered by visibility; read-only.
     */
    public function index(IndexServicesRequest $request): AnonymousResourceCollection
    {
        $services = Service::query()
            ->when($request->has('is_visible'), fn (Builder $query) => $query->where('is_visible', $request->boolean('is_visible')))
            ->with(['provider', 'template', 'governorate'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return ServiceResource::collection($services);
    }
}
