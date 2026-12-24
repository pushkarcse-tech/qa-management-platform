<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class UserInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $acceptUrl,
        private readonly string $inviterName,
        private readonly Carbon $expiresAt,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You are invited to QA Bug Collaboration')
            ->greeting('Hello,')
            ->line("{$this->inviterName} has invited you to join the QA Bug Collaboration workspace.")
            ->line('Click the button below to verify your email address and set your password.')
            ->action('Accept Invitation', $this->acceptUrl)
            ->line('This single-use invitation expires on '.$this->expiresAt->copy()->setTimezone('Asia/Kolkata')->format('d M Y, H:i T').'.')
            ->line('If you were not expecting this invitation, you can safely ignore this email.');
    }
}
