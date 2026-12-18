<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MailboxUpdated implements ShouldBroadcastNow
{
    public function __construct(public int $userId, public string $eventId, public string $letterUuid, public string $kind) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('users.'.$this->userId)];
    }

    public function broadcastWith(): array
    {
        return ['event_id' => $this->eventId, 'letter_uuid' => $this->letterUuid, 'kind' => $this->kind];
    }
}
