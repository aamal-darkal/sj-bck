<?php

namespace App\Notifications;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProviderAccountReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ProviderProfile $providerProfile) {}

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
        return 'provider.reviewed';
    }

    public function toMail(User $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->isApproved() ? 'تم قبول حساب المزود' : 'تم رفض حساب المزود')
            ->line($this->message());

        if ($this->providerProfile->review_note) {
            $mail->line("ملاحظة المراجعة: {$this->providerProfile->review_note}");
        }

        return $mail->action('فتح المنصة', config('app.frontend_url'));
    }

    /**
     * @return array{message: string, provider_id: int, account_status: string, review_note: ?string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => $this->message(),
            'provider_id' => $this->providerProfile->id,
            'account_status' => $this->providerProfile->account_status,
            'review_note' => $this->providerProfile->review_note,
        ];
    }

    private function isApproved(): bool
    {
        return $this->providerProfile->account_status === 'approved';
    }

    private function message(): string
    {
        return $this->isApproved()
            ? 'تم قبول حساب المزود، ويمكنك الآن إدارة خدماتك.'
            : 'تم رفض حساب المزود.';
    }
}
