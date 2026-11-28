<?php

namespace App\Notifications;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ComplaintHandled extends Notification implements ShouldQueue
{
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
        return 'complaint.handled';
    }

    public function toMail(User $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->isResolved() ? 'تمت معالجة شكواك' : 'تم رفض شكواك')
            ->line($this->message());

        if ($this->complaint->admin_note) {
            $mail->line("ملاحظة الإدارة: {$this->complaint->admin_note}");
        }

        return $mail->action('شكاواي', config('app.frontend_url').'/complaints');
    }

    /**
     * @return array{message: string, complaint_id: int, status: string, admin_note: ?string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => $this->message(),
            'complaint_id' => $this->complaint->id,
            'status' => $this->complaint->status,
            'admin_note' => $this->complaint->admin_note,
        ];
    }

    private function isResolved(): bool
    {
        return $this->complaint->status === 'resolved';
    }

    private function message(): string
    {
        $service = $this->complaint->service->name;

        return $this->isResolved()
            ? "تمت معالجة شكواك عن الخدمة «{$service}»."
            : "تم رفض شكواك عن الخدمة «{$service}».";
    }
}
