<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\InterestResource;
use App\Models\Interest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InterestController extends Controller
{
    /**
     * List active interests.
     */
    public function index(): AnonymousResourceCollection
    {
        return InterestResource::collection(Interest::where('is_active', true)->orderBy('id')->get());
    }
}
