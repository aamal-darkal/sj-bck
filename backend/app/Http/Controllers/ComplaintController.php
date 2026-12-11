<?php

namespace App\Http\Controllers;

use App\Http\Requests\Complaints\StoreComplaintRequest;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * The tourist's complaints about services and providers; they go to the admin only.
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
     * A complaint about a publicly visible service, whose provider is taken from it,
     * or about a publicly visible provider when no service is named.
     */
    public function store(StoreComplaintRequest $request, NotificationService $notifications): JsonResponse
    {
        $service = null;

        if ($request->validated('service_id') !== null) {
            $service = Service::query()->publiclyVisible()->find($request->validated('service_id')) ?? abort(404);
        }

        $providerId = $service?->provider_id
            ?? ProviderProfile::query()->publiclyVisible()->findOrFail($request->validated('provider_id'))->id;

        $complaint = Complaint::create([
            'user_id' => $request->user()->id,
            'service_id' => $service?->id,
            'provider_id' => $providerId,
            'reason_id' => $request->validated('reason_id'),
            'text' => $request->validated('text'),
            'status' => 'open',
        ]);

        $complaint->load(['service', 'provider', 'reason']);
        DB::afterCommit(fn () => $notifications->notifyAdminsOfComplaint($complaint));

        return ComplaintResource::make($complaint)->response()->setStatusCode(201);
    }
}
