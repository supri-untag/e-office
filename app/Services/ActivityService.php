<?php

namespace App\Services;

use App\Jobs\PublishOutbox;
use App\Models\AuditLog;
use App\Models\Letter;
use App\Models\OutboxEvent;
use App\Models\User;
use App\Notifications\OfficeNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class ActivityService
{
    public function record(User $actor, string $action, Model $resource, ?Letter $letter = null): void
    {
        AuditLog::create(['actor_id' => $actor->id, 'action' => $action, 'resource_type' => $resource->getMorphClass(), 'resource_id' => $resource->id, 'letter_id' => $letter?->id, 'actor_snapshot' => $actor->snapshot()]);
    }

    public function notify(User $recipient, Letter $letter, string $kind, string $title): void
    {
        $recipient->notify(new OfficeNotification($letter->uuid, $title, $kind));
        $event = OutboxEvent::create(['user_id' => $recipient->id, 'letter_uuid' => $letter->uuid, 'kind' => $kind]);
        DB::afterCommit(function () use ($event): void {
            try {
                PublishOutbox::dispatch($event->id);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
