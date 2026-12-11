<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CloseComplaintRequest;
use App\Http\Requests\Admin\IndexComplaintsRequest;
use App\Http\Resources\AdminComplaintResource;
use App\Models\Complaint;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Complaints from tourists about services and providers. Any action against the provider goes through provider management.
 */
class ComplaintController extends Controller
{
    private const RELATIONS = ['user', 'service', 'provider.user', 'reason', 'handler'];

    public function index(IndexComplaintsRequest $request): AnonymousResourceCollection
    {
        $complaints = Complaint::query()
            ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->validated('provider_id'), fn (Builder $query, int $id) => $query->where('provider_id', $id))
            ->with(self::RELATIONS)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return AdminComplaintResource::collection($complaints);
    }

    public function show(Complaint $complaint): AdminComplaintResource
    {
        return AdminComplaintResource::make($complaint->load(self::RELATIONS));
    }

    /**
     * Resolve or reject an open complaint. The status changes only while it is still open,
     * so of two concurrent requests only one succeeds and notifies the tourist; the other gets 409.
     */
    public function update(CloseComplaintRequest $request, Complaint $complaint, NotificationService $notifications): AdminComplaintResource
    {
        $closed = Complaint::query()
            ->whereKey($complaint->id)
            ->where('status', 'open')
            ->update([
                'status' => $request->validated('status'),
                'admin_note' => $request->validated('admin_note'),
                'handled_by' => $request->user()->id,
            ]);

        abort_if($closed === 0, 409, 'هذه الشكوى مغلقة بالفعل.');

        $complaint = $complaint->fresh(self::RELATIONS);
        DB::afterCommit(fn () => $notifications->notifyTouristOfComplaint($complaint));

        return AdminComplaintResource::make($complaint);
    }
}
