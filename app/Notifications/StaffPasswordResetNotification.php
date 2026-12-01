<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StaffPasswordResetNotification extends Notification
{
    use Queueable;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{title: string, message: string} */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Your password was reset',
            'message' => 'Your password was reset to the school default. You must choose a new password on your next sign-in.',
        ];
    }
}
