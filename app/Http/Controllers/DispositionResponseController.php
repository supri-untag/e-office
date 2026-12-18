<?php

namespace App\Http\Controllers;

use App\Models\DispositionRecipient;
use App\Services\ActivityService;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispositionResponseController extends Controller
{
    public function update(Request $request, DispositionRecipient $recipient, ActivityService $activity, AttachmentService $attachments): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:start,submit,approve,revise,cancel'], 'body' => ['nullable', 'string', 'max:20000', 'required_if:action,submit,revise,cancel'], 'attachments' => ['nullable', 'array', 'max:10'], 'attachments.*' => ['file', 'mimes:pdf,docx,xlsx,jpg,jpeg,png', 'extensions:pdf,docx,xlsx,jpg,jpeg,png', 'max:20480']]);
        DB::transaction(function () use ($request, $recipient, $data, $activity, $attachments): void {
            $recipient = DispositionRecipient::with('disposition.letter')->lockForUpdate()->findOrFail($recipient->id);
            $actor = $request->user();
            $disposition = $recipient->disposition;
            $letter = $disposition->letter;
            $action = $data['action'];
            if (in_array($action, ['start', 'submit'])) {
                abort_unless($recipient->user_id === $actor->id && $actor->can('dispositions.respond'), 403);
            } else {
                abort_unless($disposition->created_by === $actor->id && $actor->can('dispositions.review'), 403);
            }
            $valid = match ($action) {
                'start' => in_array($recipient->status, ['pending', 'read', 'revision']), 'submit' => $recipient->status === 'in_progress', 'approve', 'revise' => $recipient->status === 'submitted', 'cancel' => ! in_array($recipient->status, ['completed', 'cancelled'])
            };
            if (! $valid) {
                throw ValidationException::withMessages(['action' => 'Status telah berubah. Muat ulang surat untuk melanjutkan.']);
            }
            $status = match ($action) {
                'start' => 'in_progress', 'submit' => 'submitted', 'approve' => 'completed', 'revise' => 'revision', 'cancel' => 'cancelled'
            };
            if ($action === 'submit') {
                $response = $recipient->responses()->create(['created_by' => $actor->id, 'body' => $data['body']]);
                $attachments->store($letter, $actor, $data['attachments'] ?? [], $response);
            } elseif (in_array($action, ['approve', 'revise'])) {
                $recipient->responses()->latest('id')->firstOrFail()->update(['review_status' => $status, 'review_note' => $data['body'] ?? null, 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
            } elseif ($action === 'cancel') {
                $recipient->responses()->create(['created_by' => $actor->id, 'body' => $data['body'], 'review_status' => 'cancelled']);
            }
            $recipient->update(['status' => $status, 'read_at' => $recipient->read_at ?? now(), 'completed_at' => $status === 'completed' ? now() : null]);
            $activity->record($actor, 'Disposisi: '.$status, $disposition, $letter);
            $notify = $actor->id === $recipient->user_id ? $disposition->creator : $recipient->user;
            $activity->notify($notify, $letter, 'disposition_status', 'Status disposisi diperbarui: '.$status);
        });

        return back()->with('success', 'Status disposisi diperbarui.');
    }
}
