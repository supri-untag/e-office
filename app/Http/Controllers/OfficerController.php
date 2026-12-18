<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterRegistration;
use App\Models\Unit;
use App\Services\ActivityService;
use App\Services\AttachmentService;
use App\Services\LetterService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OfficerController extends Controller
{
    public function index(Request $request, MailboxController $mailbox): Response
    {
        abort_unless($request->user()->can('officer.view_register') && $request->user()->unit_id, 403);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'year' => ['nullable', 'integer', 'between:2000,2200']]);
        $registrations = LetterRegistration::where('unit_id', $request->user()->unit_id)->when($filters['year'] ?? null, fn ($q, $year) => $q->where('year', $year))->where(function ($q) use ($filters) {
            if ($search = $filters['q'] ?? null) {
                $q->where('agenda_number', 'like', '%'.$search.'%')->orWhereHas('letter', fn ($q) => $q->where('subject', 'like', '%'.$search.'%')->orWhere('number', 'like', '%'.$search.'%'));
            }
        })->with(['letter' => fn ($q) => $q->withCount('recipients')])->latest('id')->paginate(20)->withQueryString();

        return Inertia::render('Officer', ['registrations' => $registrations, 'filters' => $filters, ...$mailbox->directory()]);
    }

    public function store(Request $request, LetterService $letters, AttachmentService $attachments, ActivityService $activity): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('officer.register') && $user->unit_id, 403);
        $data = $request->validate(['idempotency_key' => ['required', 'uuid'], 'subject' => ['required', 'string', 'max:255'], 'external_sender' => ['required', 'string', 'max:255'], 'number' => ['required', 'string', 'max:255'], 'letter_date' => ['required', 'date'], 'received_at' => ['required', 'date'], 'body' => ['nullable', 'string', 'max:100000'], 'priority' => ['required', 'in:normal,penting,segera'], 'confidentiality' => ['required', 'in:biasa,terbatas,rahasia'], 'attachments' => ['required', 'array', 'min:1', 'max:10'], 'attachments.*' => ['required', 'file', 'mimes:pdf,docx,xlsx,jpg,jpeg,png', 'extensions:pdf,docx,xlsx,jpg,jpeg,png', 'max:20480']]);
        DB::transaction(function () use ($user, $data, $attachments, $activity): void {
            $unit = Unit::lockForUpdate()->findOrFail($user->unit_id);
            if (Letter::where('created_by', $user->id)->where('idempotency_key', $data['idempotency_key'])->exists()) {
                return;
            }
            $received = Carbon::parse($data['received_at'], config('eoffice.timezone'));
            $sequence = (int) LetterRegistration::where('unit_id', $unit->id)->where('register_type', 'masuk')->where('year', $received->year)->max('sequence') + 1;
            $letter = Letter::create([...collect($data)->only(['subject', 'external_sender', 'number', 'letter_date', 'body', 'priority', 'confidentiality', 'idempotency_key'])->all(), 'created_by' => $user->id, 'origin_type' => 'external', 'sender_snapshot' => ['name' => $data['external_sender'], 'unit' => 'Eksternal'], 'status' => 'sent', 'sent_at' => now()]);
            $letter->registrations()->create(['unit_id' => $unit->id, 'registered_by' => $user->id, 'year' => $received->year, 'sequence' => $sequence, 'agenda_number' => str_pad((string) $sequence, 4, '0', STR_PAD_LEFT).'/'.$unit->code.'/'.$received->year, 'received_at' => $received->utc()]);
            $attachments->store($letter, $user, $data['attachments']);
            $activity->record($user, 'Surat eksternal diregistrasi', $letter, $letter);
        }, 3);

        return back()->with('success', 'Surat diregistrasi. Pilih Distribusikan untuk mengirim ke penerima.');
    }

    public function distribute(Request $request, LetterRegistration $registration, LetterService $letters, ActivityService $activity): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('officer.distribute') && $user->unit_id === $registration->unit_id, 403);
        $data = $request->validate(['recipient_ids' => ['required', 'array', 'min:1'], 'recipient_ids.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where('active', true)], 'idempotency_key' => ['required', 'uuid'], 'note' => ['nullable', 'string', 'max:10000']]);
        DB::transaction(function () use ($user, $registration, $letters, $activity, $data): void {
            $letter = Letter::lockForUpdate()->findOrFail($registration->letter_id);
            if ($letter->deliveries()->where('idempotency_key', $data['idempotency_key'])->exists()) {
                return;
            }
            $letters->deliver($user, $letter, $data['recipient_ids'], [], 'distribution', $data['idempotency_key'], $data['note'] ?? null);
            $activity->record($user, 'Surat didistribusikan', $letter, $letter);
        });

        return back()->with('success', 'Surat berhasil didistribusikan.');
    }
}
