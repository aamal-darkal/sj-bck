<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the provider that a booking reached their booking system (new) or was cancelled there.
 */
class BookingReceived extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  'new'|'cancelled'  $event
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
        return $this->event === 'new' ? 'booking.received' : 'booking.cancelled';
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->event === 'new' ? 'حجز جديد' : 'إلغاء حجز')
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

        return $this->event === 'new'
            ? "حجز جديد لخدمة «{$service}» ({$dates}، {$this->booking->persons} أشخاص) بالمرجع {$this->booking->external_reference}."
            : "أُلغي حجز خدمة «{$service}» ({$dates}) بالمرجع {$this->booking->external_reference}.";
    }
}
