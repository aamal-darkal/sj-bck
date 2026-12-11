<?php

namespace App\Notifications;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewComplaintFiled extends Notification implements ShouldQueue
{
    public const TYPE = 'complaint.filed';

    use Queueable;

    public function __construct(public Complaint $complaint) {}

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
            ->subject('شكوى جديدة')
            ->line($this->message())
            ->action('مراجعة الشكاوى', config('app.frontend_url').'/admin/complaints/'.$this->complaint->id);
    }

    /**
     * @return array{message: string, complaint_id: int, service_name: ?string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => $this->message(),
            'complaint_id' => $this->complaint->id,
            'service_name' => $this->complaint->service?->name,
        ];
    }

    private function message(): string
    {
        $subject = $this->complaint->subjectLabel();

        return $this->complaint->type() === 'service'
            ? "شكوى جديدة عن {$subject} لدى «{$this->complaint->provider->business_name}»."
            : "شكوى جديدة عن {$subject}.";
    }
}
