<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingCancellationFailedForAdmins extends Notification implements ShouldQueue
{
    public const TYPE = 'booking.cancellation_failed';

    use Queueable;

    public function __construct(public Booking $booking) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Store the in-app notification during the request; only the mail waits for the queue worker.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function databaseType(User $notifiable): string
    {
        return self::TYPE;
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تعذّر إلغاء حجز عند المزوّد')
            ->line($this->message())
            ->action('متابعة الحجوزات', config('app.frontend_url').'/admin/bookings');
    }

    /**
     * @return array{message: string, booking_id: int, service_name: string, provider_name: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => $this->message(),
            'booking_id' => $this->booking->id,
            'service_name' => $this->booking->service->name,
            'provider_name' => $this->booking->service->provider->business_name,
        ];
    }

    private function message(): string
    {
        return "ألغى السائح حجز «{$this->booking->service->name}» أثناء إرساله، وتعذّر إلغاؤه عند المزوّد «{$this->booking->service->provider->business_name}» بعد استنفاد المحاولات. قد يبقى الحجز قائماً لدى المزوّد.";
    }
}
