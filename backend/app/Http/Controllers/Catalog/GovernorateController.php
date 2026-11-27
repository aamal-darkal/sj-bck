<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\GovernorateResource;
use App\Models\Governorate;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GovernorateController extends Controller
{
    /**
     * List governorates with their coordinates.
     */
    public function index(): AnonymousResourceCollection
    {
        return GovernorateResource::collection(Governorate::orderBy('id')->get());
    }
}
