<?php

namespace App\Notifications;

use App\Models\GroupTrip;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a registered tourist that the office cancelled the group trip, with the office's reason.
 */
class GroupTripCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public GroupTrip $trip) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function databaseType(User $notifiable): string
    {
        return 'group_trip.cancelled';
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('إلغاء رحلة')
            ->line($this->message())
            ->action('رحلاتي الجماعية', config('app.frontend_url').'/my-group-trips');
    }

    /**
     * @return array{message: string, group_trip_id: int}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => $this->message(),
            'group_trip_id' => $this->trip->id,
        ];
    }

    private function message(): string
    {
        return "ألغى المكتب رحلة «{$this->trip->title}» ({$this->trip->start_date->toDateString()}). السبب: {$this->trip->cancellation_reason}";
    }
}
