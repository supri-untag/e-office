<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\LetterDelivery;
use App\Models\LetterMailbox;
use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LetterService
{
    public function __construct(private ActivityService $activity, private AttachmentService $attachments) {}

    public function save(User $actor, array $data, ?Letter $letter = null): Letter
    {
        return DB::transaction(function () use ($actor, $data, $letter): Letter {
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if ($letter) {
                $letter = Letter::lockForUpdate()->findOrFail($letter->id);
                Gate::forUser($actor)->authorize('update', $letter);
            } else {
                $existing = Letter::where('created_by', $actor->id)->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing;
                }
            }
            $attributes = collect($data)->only(['subject', 'body', 'number', 'letter_date', 'category', 'priority', 'confidentiality'])->all();
            $attributes['draft_recipients'] = collect($data)->only(['recipient_ids', 'cc_ids', 'position_ids'])->all();
            if (! $letter) {
                $reply = isset($data['reply_to_uuid']) ? Letter::where('uuid', $data['reply_to_uuid'])->firstOrFail() : null;
                if ($reply) {
                    Gate::forUser($actor)->authorize('reply', $reply);
                }
                $letter = Letter::create([...$attributes, 'created_by' => $actor->id, 'sender_snapshot' => $actor->snapshot(), 'idempotency_key' => $data['idempotency_key'], 'reply_to_id' => $reply?->id]);
            } else {
                $letter->update($attributes);
            }
            LetterMailbox::firstOrCreate(['letter_id' => $letter->id, 'user_id' => $actor->id]);
            $this->activity->record($actor, 'Draft disimpan', $letter, $letter);
            if ($data['intent'] === 'send') {
                Gate::forUser($actor)->authorize('send', $letter);
                $ids = $this->resolveRecipients($data);
                $this->attachments->store($letter, $actor, $data['attachments'] ?? []);
                $letter->update(['status' => 'sent', 'sent_at' => now(), 'draft_recipients' => null]);
                $this->deliver($actor, $letter, $ids, $data['cc_ids'] ?? [], 'direct', $data['idempotency_key']);
                $this->activity->record($actor, 'Surat dikirim', $letter, $letter);
            } else {
                $this->attachments->store($letter, $actor, $data['attachments'] ?? []);
            }

            return $letter;
        }, 3);
    }

    public function resolveRecipients(array $data): array
    {
        $ids = $data['recipient_ids'] ?? [];
        foreach (Position::with(['assignments' => fn ($query) => $query->where('start_at', '<=', today(config('eoffice.timezone')))->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', today(config('eoffice.timezone'))))])->whereIn('id', $data['position_ids'] ?? [])->get() as $position) {
            if ($position->assignments->count() !== 1) {
                throw ValidationException::withMessages(['position_ids' => 'Jabatan '.$position->name.' belum memiliki tepat satu pemegang aktif. Pilih pengguna secara langsung.']);
            }
            $ids[] = $position->assignments->first()->user_id;
        }
        $ids = array_values(array_unique($ids));
        if (! $ids || User::whereIn('id', $ids)->where('active', true)->count() !== count($ids)) {
            throw ValidationException::withMessages(['recipient_ids' => 'Pilih minimal satu penerima aktif.']);
        }

        return $ids;
    }

    public function deliver(User $actor, Letter $letter, array $ids, array $ccIds, string $kind, string $key, ?string $note = null): LetterDelivery
    {
        $existing = $letter->deliveries()->where('idempotency_key', $key)->first();
        if ($existing) {
            return $existing;
        }
        $recipientIds = array_values(array_unique([...$ids, ...$ccIds]));
        $users = User::whereIn('id', $recipientIds)->where('active', true)->orderBy('id')->lockForUpdate()->get();
        if ($users->count() !== count($recipientIds)) {
            throw ValidationException::withMessages(['recipient_ids' => 'Status penerima berubah. Pilih akun aktif dan coba kembali.']);
        }
        $delivery = $letter->deliveries()->create(['actor_id' => $actor->id, 'kind' => $kind, 'idempotency_key' => $key, 'note' => $note]);
        foreach ($users as $recipient) {
            $delivery->recipients()->create(['letter_id' => $letter->id, 'user_id' => $recipient->id, 'role' => in_array($recipient->id, $ids) ? 'to' : 'cc', 'recipient_snapshot' => $recipient->snapshot(), 'delivered_at' => now()]);
            LetterMailbox::firstOrCreate(['letter_id' => $letter->id, 'user_id' => $recipient->id]);
            $this->activity->notify($recipient, $letter, $kind, $kind === 'disposition' ? 'Disposisi baru untuk Anda' : 'Surat baru: '.$letter->subject);
        }

        return $delivery;
    }
}
