<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDispositionRequest;
use App\Models\Disposition;
use App\Models\Letter;
use App\Services\DispositionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class DispositionController extends Controller
{
    public function store(StoreDispositionRequest $request, Letter $letter, DispositionService $service): RedirectResponse
    {
        $service->create($request->user(), $letter, $request->validated());

        return back()->with('success', 'Disposisi berhasil dikirim.');
    }

    public function print(Request $request, Disposition $disposition): Response
    {
        Gate::authorize('view', $disposition);
        $disposition->load(['letter.registrations', 'recipients' => fn ($q) => $disposition->created_by === $request->user()->id ? $q : $q->where('user_id', $request->user()->id)]);

        $receivedAt = $disposition->letter->registrations->first()?->received_at
            ?? $disposition->letter->recipients()->where('user_id', $disposition->created_by)->oldest('delivered_at')->first()?->delivered_at
            ?? $disposition->letter->sent_at;

        return Pdf::loadView('disposition-print', ['disposition' => $disposition, 'receivedAt' => $receivedAt])->setPaper('a4')->stream('disposisi-'.$disposition->uuid.'.pdf', ['Attachment' => false]);
    }
}
