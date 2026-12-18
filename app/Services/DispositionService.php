<?php

namespace App\Services;

use App\Models\Disposition;
use App\Models\DispositionAction;
use App\Models\DispositionRecipient;
use App\Models\Letter;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispositionService
{
    public function __construct(private LetterService $letters, private ActivityService $activity) {}

    public function create(User $actor, Letter $letter, array $data): Disposition
    {
        return DB::transaction(function () use ($actor, $letter, $data): Disposition {
            Letter::whereKey($letter->id)->lockForUpdate()->firstOrFail();
            $existing = Disposition::where('created_by', $actor->id)->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
            if ($letter->status !== 'sent') {
                throw ValidationException::withMessages(['recipients' => 'Surat harus dikirim sebelum dibuat disposisi.']);
            }
            $parent = null;
            $ancestors = [$actor->id];
            if (! empty($data['parent_recipient_id'])) {
                abort_unless($actor->can('dispositions.delegate'), 403);
                $parent = DispositionRecipient::with('disposition')->lockForUpdate()->findOrFail($data['parent_recipient_id']);
                abort_unless($parent->user_id === $actor->id && $parent->disposition->letter_id === $letter->id && ! in_array($parent->status, ['completed', 'cancelled']), 403);
                $cursor = $parent;
                while ($cursor) {
                    $ancestors[] = $cursor->disposition->created_by;
                    $cursor = $cursor->disposition->parentRecipient;
                }
            }
            $depth = $parent ? $parent->disposition->depth + 1 : 1;
            if ($depth > config('eoffice.max_delegation_depth')) {
                throw ValidationException::withMessages(['recipients' => 'Batas kedalaman disposisi telah tercapai.']);
            }
            $ids = array_column($data['recipients'], 'user_id');
            if (array_intersect($ids, $ancestors)) {
                throw ValidationException::withMessages(['recipients' => 'Penerima tidak boleh membentuk siklus disposisi.']);
            }
            $disposition = Disposition::create(['letter_id' => $letter->id, 'created_by' => $actor->id, 'parent_recipient_id' => $parent?->id, 'depth' => $depth, 'instruction' => $data['instruction'] ?? null, 'creator_snapshot' => $actor->snapshot(), 'idempotency_key' => $data['idempotency_key'], 'issued_at' => now()]);
            $delivery = $this->letters->deliver($actor, $letter, $ids, [], 'disposition', $data['idempotency_key']);
            foreach ($data['recipients'] as $recipientData) {
                $recipient = User::findOrFail($recipientData['user_id']);
                $disposition->recipients()->create(['user_id' => $recipient->id, 'delivery_recipient_id' => $delivery->recipients()->where('user_id', $recipient->id)->firstOrFail()->id, 'recipient_snapshot' => $recipient->snapshot(), 'actions' => DispositionAction::whereIn('id', $recipientData['actions'])->orderBy('sort')->get(['id', 'code', 'name'])->toArray(), 'instruction' => $recipientData['instruction'] ?? null, 'due_at' => ! empty($recipientData['due_at']) ? Carbon::parse($recipientData['due_at'], config('eoffice.timezone'))->endOfDay()->utc() : null]);
            }
            $this->activity->record($actor, $parent ? 'Disposisi dilanjutkan' : 'Disposisi diterbitkan', $disposition, $letter);

            return $disposition;
        }, 3);
    }
}
