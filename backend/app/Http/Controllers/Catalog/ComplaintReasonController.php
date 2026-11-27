<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\ComplaintReasonResource;
use App\Models\ComplaintReason;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ComplaintReasonController extends Controller
{
    /**
     * List complaint reasons for the complaint form.
     */
    public function index(): AnonymousResourceCollection
    {
        return ComplaintReasonResource::collection(ComplaintReason::orderBy('id')->get());
    }
}
