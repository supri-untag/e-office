<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class OfficeNotification extends Notification
{
    public function __construct(public string $letterUuid, public string $title, public string $kind) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['letter_uuid' => $this->letterUuid, 'title' => $this->title, 'kind' => $this->kind];
    }
}
