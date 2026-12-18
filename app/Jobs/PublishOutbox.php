<?php

namespace App\Jobs;

use App\Events\MailboxUpdated;
use App\Models\OutboxEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class PublishOutbox implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 20;

    public array $backoff = [1, 5, 15, 60];

    public function __construct(public int $eventId) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $event = OutboxEvent::lockForUpdate()->find($this->eventId);
            if (! $event || $event->published_at || config('broadcasting.default') === 'null') {
                return;
            }
            event(new MailboxUpdated($event->user_id, $event->uuid, $event->letter_uuid, $event->kind));
            $event->update(['published_at' => now()]);
        });
    }
}
