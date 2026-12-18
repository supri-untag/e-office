<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLetterRequest;
use App\Models\DispositionRecipient;
use App\Models\Letter;
use App\Models\LetterMailbox;
use App\Services\ActivityService;
use App\Services\LetterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LetterController extends Controller
{
    public function store(StoreLetterRequest $request, LetterService $service): RedirectResponse
    {
        $letter = $service->save($request->user(), $request->validated());

        return redirect()->route('letters.show', ['letter' => $letter, 'folder' => $letter->status === 'draft' ? 'drafts' : 'sent'])->with('success', $letter->status === 'draft' ? 'Draft berhasil disimpan.' : 'Surat berhasil dikirim.');
    }

    public function update(StoreLetterRequest $request, Letter $letter, LetterService $service): RedirectResponse
    {
        Gate::authorize('update', $letter);
        $letter = $service->save($request->user(), $request->validated(), $letter);

        return redirect()->route('letters.show', ['letter' => $letter, 'folder' => $letter->status === 'draft' ? 'drafts' : 'sent'])->with('success', $letter->status === 'draft' ? 'Draft diperbarui.' : 'Surat berhasil dikirim.');
    }

    public function read(Request $request, Letter $letter, ActivityService $activity): RedirectResponse
    {
        Gate::authorize('view', $letter);
        DB::transaction(function () use ($request, $letter, $activity): void {
            $changed = $letter->recipients()->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
            DispositionRecipient::where('user_id', $request->user()->id)->where('status', 'pending')->whereHas('disposition', fn ($q) => $q->where('letter_id', $letter->id))->update(['status' => 'read', 'read_at' => now()]);
            if ($changed) {
                $activity->record($request->user(), 'Surat dibaca', $letter, $letter);
            }
        });

        return redirect()->route('letters.show', ['letter' => $letter, 'folder' => $request->input('folder', 'inbox')]);
    }

    public function mailbox(Request $request, Letter $letter, ActivityService $activity): RedirectResponse
    {
        Gate::authorize('archive', $letter);
        $data = $request->validate(['action' => ['required', 'in:archive,star']]);
        DB::transaction(function () use ($request, $letter, $activity, $data): void {
            $mailbox = LetterMailbox::firstOrCreate(['letter_id' => $letter->id, 'user_id' => $request->user()->id]);
            $mailbox = LetterMailbox::lockForUpdate()->findOrFail($mailbox->id);
            $field = $data['action'] === 'archive' ? 'archived_at' : 'starred_at';
            $mailbox->update([$field => $mailbox->$field ? null : now()]);
            $activity->record($request->user(), $data['action'] === 'archive' ? 'Arsip pribadi diperbarui' : 'Penanda penting diperbarui', $letter, $letter);
        });

        return back()->with('success', 'Kotak surat diperbarui.');
    }

    public function destroy(Request $request, Letter $letter, ActivityService $activity): RedirectResponse
    {
        Gate::authorize('delete', $letter);
        DB::transaction(function () use ($request, $letter, $activity): void {
            $locked = Letter::lockForUpdate()->findOrFail($letter->id);
            Gate::authorize('delete', $locked);
            $activity->record($request->user(), 'Draft dihapus', $locked, $locked);
            // Preserve the source and audit history while removing the private draft from the mailbox.
            $locked->update(['status' => 'deleted']);
        });

        return redirect()->route('mailbox', ['folder' => 'drafts'])->with('success', 'Draft dihapus.');
    }
}
