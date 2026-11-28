<?php

namespace App\Notifications;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewProviderRegistered extends Notification implements ShouldQueue
{
    public const TYPE = 'provider.registered';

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
        return self::TYPE;
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تسجيل مزود خدمة جديد')
            ->line("سجّل المزود «{$this->providerProfile->business_name}» وحسابه بانتظار المراجعة.")
            ->action('مراجعة المزودين', config('app.frontend_url').'/admin/providers');
    }

    /**
     * @return array{message: string, provider_id: int, business_name: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => "مزود خدمة جديد بانتظار المراجعة: {$this->providerProfile->business_name}",
            'provider_id' => $this->providerProfile->id,
            'business_name' => $this->providerProfile->business_name,
        ];
    }
}
