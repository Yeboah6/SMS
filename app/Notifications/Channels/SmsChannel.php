<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\Contracts\SmsNotification;
use App\Services\TwilioSmsGateway;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class SmsChannel
{
    public function __construct(private TwilioSmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notification instanceof SmsNotification || ! $notifiable instanceof User) {
            throw new InvalidArgumentException('SMS delivery requires a user and an SMS-capable notification.');
        }

        $recipients = $notification->recipients($notifiable);

        if ($recipients === []) {
            Log::warning('An SMS notification was skipped because the recipient has no linked phone number.', [
                'notification' => class_basename($notification),
                'notifiable_id' => $notifiable->id,
            ]);

            return;
        }

        foreach ($recipients as $recipient) {
            $this->gateway->send($recipient, $notification->toSms($notifiable));
        }
    }
}
