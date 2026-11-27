<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransportModeRequest;
use App\Http\Resources\TransportModeResource;
use App\Models\TransportMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class TransportModeController extends Controller
{
    /**
     * Create a transport mode with its estimated price per km.
     */
    public function store(TransportModeRequest $request): JsonResponse
    {
        return TransportModeResource::make(TransportMode::create($request->validated()))->response()->setStatusCode(201);
    }

    /**
     * Update a transport mode's name or price per km.
     */
    public function update(TransportModeRequest $request, TransportMode $transportMode): TransportModeResource
    {
        $transportMode->update($request->validated());

        return TransportModeResource::make($transportMode);
    }

    /**
     * Delete a transport mode that no plan uses.
     */
    public function destroy(TransportMode $transportMode): Response
    {
        abort_if($transportMode->isInUse(), 409, 'لا يمكن حذف نمط التنقل لأنه مستخدم في خطط رحلات.');

        $transportMode->delete();

        return response()->noContent();
    }
}
