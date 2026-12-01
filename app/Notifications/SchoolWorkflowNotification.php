<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SchoolWorkflowNotification extends Notification
{
    public function __construct(
        private string $title,
        private string $body,
        private string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ];
    }
}
