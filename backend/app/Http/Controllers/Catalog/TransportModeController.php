<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransportModeResource;
use App\Models\TransportMode;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransportModeController extends Controller
{
    /**
     * List transport modes with their price per km.
     */
    public function index(): AnonymousResourceCollection
    {
        return TransportModeResource::collection(TransportMode::orderBy('id')->get());
    }
}
