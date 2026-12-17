<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class OxygenCritiqueNotification extends Notification
{
    /** @param array<string, mixed> $details */
    public function __construct(private readonly array $details) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return $this->details;
    }
}
