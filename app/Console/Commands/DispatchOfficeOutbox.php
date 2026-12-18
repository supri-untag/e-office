<?php

namespace App\Console\Commands;

use App\Jobs\PublishOutbox;
use App\Models\OutboxEvent;
use Illuminate\Console\Command;

class DispatchOfficeOutbox extends Command
{
    protected $signature = 'eoffice:dispatch-outbox';

    protected $description = 'Retry delivery of committed mailbox events';

    public function handle(): int
    {
        if (config('broadcasting.default') === 'null') {
            return self::SUCCESS;
        }
        OutboxEvent::whereNull('published_at')->orderBy('id')->limit(100)->get()->each(fn ($event) => PublishOutbox::dispatch($event->id));

        return self::SUCCESS;
    }
}
