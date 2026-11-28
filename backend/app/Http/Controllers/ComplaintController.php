<?php

namespace App\Http\Controllers;

use App\Http\Requests\Complaints\StoreComplaintRequest;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Models\Service;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * The tourist's complaints about services; they go to the admin only.
 */
class ComplaintController extends Controller
{
    /**
     * Newest first, including complaints about services hidden since.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $complaints = Complaint::query()
            ->whereBelongsTo($request->user())
            ->with(['service', 'provider', 'reason'])
            ->latest('id')
            ->paginate(20);

        return ComplaintResource::collection($complaints);
    }

    /**
     * A complaint about a publicly visible service; its provider is taken from the service.
     */
    public function store(StoreComplaintRequest $request, NotificationService $notifications): JsonResponse
    {
        $service = Service::query()->publiclyVisible()->find($request->validated('service_id')) ?? abort(404);

        $complaint = Complaint::create([
            'user_id' => $request->user()->id,
            'service_id' => $service->id,
            'provider_id' => $service->provider_id,
            'reason_id' => $request->validated('reason_id'),
            'text' => $request->validated('text'),
            'status' => 'open',
        ]);

        $complaint->load(['service', 'provider', 'reason']);
        DB::afterCommit(fn () => $notifications->notifyAdminsOfComplaint($complaint));

        return ComplaintResource::make($complaint)->response()->setStatusCode(201);
    }
}
