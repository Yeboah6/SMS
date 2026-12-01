<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StaffInternalAccountCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(private string $internalEmail) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{title: string, internal_email: string, message: string} */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Your school sign-in is ready',
            'internal_email' => $this->internalEmail,
            'message' => 'Use this internal address to sign in. Set a new password the first time you sign in.',
        ];
    }
}
