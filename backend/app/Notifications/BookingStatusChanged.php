<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the tourist that their booking changed status (or that a cancellation could not be sent).
 */
class BookingStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking, public bool $cancellationFailed = false) {}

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
        return 'booking.status_changed';
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تحديث على حجزك')
            ->line($this->message())
            ->action('عرض الحجز', config('app.frontend_url').$this->bookingPath());
    }

    /**
     * @return array{message: string, booking_id: int, status: string, group_trip_id: int|null}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => $this->message(),
            'booking_id' => $this->booking->id,
            'status' => $this->booking->status,
            'group_trip_id' => $this->booking->group_trip_id,
        ];
    }

    /**
     * A tourist's booking has its own page; an office booking for a group trip is shown on the trip's page.
     */
    private function bookingPath(): string
    {
        return $this->booking->group_trip_id
            ? '/provider/group-trips/'.$this->booking->group_trip_id
            : '/bookings/'.$this->booking->id;
    }

    private function message(): string
    {
        $service = $this->booking->service->name;

        if ($this->cancellationFailed) {
            return "تعذّر إرسال طلب إلغاء حجز «{$service}» إلى المزوّد، وبقي الحجز كما كان. حاول مجدداً لاحقاً.";
        }

        return match ($this->booking->status) {
            'pending' => "وصل طلب حجز «{$service}» إلى المزوّد وهو بانتظار التأكيد.",
            'confirmed' => "أكّد المزوّد حجز «{$service}».",
            'rejected' => "رفض المزوّد حجز «{$service}».",
            'cancelled' => "تم إلغاء حجز «{$service}».",
            'failed' => "تعذّر إرسال طلب حجز «{$service}» إلى المزوّد. يمكنك المحاولة مجدداً.",
            default => "تغيّرت حالة حجز «{$service}».",
        };
    }
}
