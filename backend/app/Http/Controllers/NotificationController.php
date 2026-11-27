<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    /**
     * List the user's notifications, newest first, with the unread count.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return NotificationResource::collection($request->user()->notifications()->paginate(20))
            ->additional(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    /**
     * Mark one of the user's notifications as read.
     */
    public function update(Request $request, string $notification): NotificationResource
    {
        $notification = $request->user()->notifications()->findOrFail($notification);

        $notification->markAsRead();

        return NotificationResource::make($notification);
    }

    /**
     * Mark all of the user's notifications as read.
     */
    public function markAllAsRead(Request $request): Response
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->noContent();
    }
}
