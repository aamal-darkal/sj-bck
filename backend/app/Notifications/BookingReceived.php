<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the provider that a booking reached their booking system (new), that the tourist asked to cancel it, or that it was cancelled there.
 */
class BookingReceived extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  'new'|'cancel_requested'|'cancelled'  $event
     */
    public function __construct(public Booking $booking, public string $event = 'new') {}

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
        return match ($this->event) {
            'new' => 'booking.received',
            'cancel_requested' => 'booking.cancel_requested',
            default => 'booking.cancelled',
        };
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(match ($this->event) {
                'new' => 'حجز جديد',
                'cancel_requested' => 'طلب إلغاء حجز',
                default => 'إلغاء حجز',
            })
            ->line($this->message())
            ->action('عرض الحجوزات', config('app.frontend_url').'/provider/bookings');
    }

    /**
     * @return array{message: string, booking_id: int}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => $this->message(),
            'booking_id' => $this->booking->id,
        ];
    }

    private function message(): string
    {
        $service = $this->booking->service->name;
        $dates = $this->booking->start_date->toDateString().' → '.$this->booking->end_date->toDateString();

        return match ($this->event) {
            'new' => "حجز جديد لخدمة «{$service}» ({$dates}، {$this->booking->persons} أشخاص) بالمرجع {$this->booking->external_reference}.",
            'cancel_requested' => "طلب السائح إلغاء حجز خدمة «{$service}» ({$dates}) بالمرجع {$this->booking->external_reference}.",
            default => "أُلغي حجز خدمة «{$service}» ({$dates}) بالمرجع {$this->booking->external_reference}.",
        };
    }
}
