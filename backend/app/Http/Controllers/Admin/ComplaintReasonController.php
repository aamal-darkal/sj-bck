<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ComplaintReasonRequest;
use App\Http\Resources\ComplaintReasonResource;
use App\Models\ComplaintReason;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ComplaintReasonController extends Controller
{
    /**
     * Create a complaint reason.
     */
    public function store(ComplaintReasonRequest $request): JsonResponse
    {
        return ComplaintReasonResource::make(ComplaintReason::create($request->validated()))->response()->setStatusCode(201);
    }

    /**
     * Update a complaint reason's label.
     */
    public function update(ComplaintReasonRequest $request, ComplaintReason $complaintReason): ComplaintReasonResource
    {
        $complaintReason->update($request->validated());

        return ComplaintReasonResource::make($complaintReason);
    }

    /**
     * Delete a complaint reason that no complaint uses.
     */
    public function destroy(ComplaintReason $complaintReason): Response
    {
        abort_if($complaintReason->isInUse(), 409, 'لا يمكن حذف سبب الشكوى لأنه مستخدم في شكاوى.');

        $complaintReason->delete();

        return response()->noContent();
    }
}
