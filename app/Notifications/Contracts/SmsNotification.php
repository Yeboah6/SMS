<?php

namespace App\Notifications\Contracts;

interface SmsNotification
{
    public function toSms(object $notifiable): string;

    /** @return list<string> */
    public function recipients(object $notifiable): array;
}
