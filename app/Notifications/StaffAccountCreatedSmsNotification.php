<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\SmsNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class StaffAccountCreatedSmsNotification extends Notification implements ShouldQueue, SmsNotification
{
    use Queueable;

    public function __construct(private string $internalEmail)
    {
        $this->afterCommit();
    }

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [SmsChannel::class];
    }

    public function toSms(object $notifiable): string
    {
        return $this->internalEmail;
    }

    /** @return list<string> */
    public function recipients(object $notifiable): array
    {
        return $notifiable instanceof User
            ? $notifiable->routeNotificationForStaffSms()
            : [];
    }
}
