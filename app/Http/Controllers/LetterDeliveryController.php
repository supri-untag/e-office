<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Services\ActivityService;
use App\Services\LetterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LetterDeliveryController extends Controller
{
    public function store(Request $request, Letter $letter, LetterService $service, ActivityService $activity): RedirectResponse
    {
        Gate::authorize('forward', $letter);
        $data = $request->validate(['recipient_ids' => ['required', 'array', 'min:1', 'max:100'], 'recipient_ids.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where('active', true)], 'note' => ['nullable', 'string', 'max:10000'], 'idempotency_key' => ['required', 'uuid']]);
        DB::transaction(function () use ($request, $letter, $service, $activity, $data): void {
            Letter::whereKey($letter->id)->lockForUpdate()->firstOrFail();
            if ($letter->deliveries()->where('idempotency_key', $data['idempotency_key'])->exists()) {
                return;
            }
            $service->deliver($request->user(), $letter, $data['recipient_ids'], [], 'forward', $data['idempotency_key'], $data['note'] ?? null);
            $activity->record($request->user(), 'Surat diteruskan', $letter, $letter);
        });

        return back()->with('success', 'Surat berhasil diteruskan.');
    }
}
