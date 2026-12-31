<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceTemplateResource;
use App\Models\ServiceTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ServiceTemplateController extends Controller
{
    /**
     * Templates the signed-in provider can create services from, with their fields.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $templates = ServiceTemplate::query()
            ->availableTo($request->user()->providerProfile)
            ->with(['category.tripTypes', 'subCategory', 'fields'])
            ->orderBy('name')
            ->get();

        return ServiceTemplateResource::collection($templates);
    }
}
