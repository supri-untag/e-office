<?php

namespace App\Http\Controllers;

use App\Models\Disposition;
use App\Models\DispositionAction;
use App\Models\Letter;
use App\Models\LetterCategory;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MailboxController extends Controller
{
    public function index(Request $request, string $folder = 'inbox'): Response
    {
        return $this->render($request, $folder);
    }

    public function show(Request $request, Letter $letter): Response
    {
        Gate::authorize('view', $letter);

        return $this->render($request, $request->string('folder', 'inbox')->toString(), $letter);
    }

    private function query(User $user, string $folder): Builder
    {
        $query = Letter::accessibleTo($user);
        $mailbox = fn ($q) => $q->where('user_id', $user->id);

        return match ($folder) {
            'sent' => $query->where('created_by', $user->id)->where('status', 'sent'),
            'drafts' => $query->where('created_by', $user->id)->where('status', 'draft'),
            'starred' => $query->whereHas('mailboxes', fn ($q) => $mailbox($q)->whereNotNull('starred_at')),
            'archive' => $query->whereHas('mailboxes', fn ($q) => $mailbox($q)->whereNotNull('archived_at')),
            'dispositions-out' => $query->whereHas('dispositions', fn ($q) => $q->where('created_by', $user->id)),
            'dispositions', 'in-progress', 'completed' => $query->whereHas('dispositions.recipients', function ($q) use ($user, $folder) {
                $q->where('user_id', $user->id);
                if ($folder === 'in-progress') {
                    $q->whereIn('status', ['in_progress', 'submitted', 'revision']);
                } elseif ($folder === 'completed') {
                    $q->where('status', 'completed');
                } else {
                    $q->whereNotIn('status', ['completed', 'cancelled']);
                }
            }),
            default => $query->where('status', 'sent')->whereHas('recipients', fn ($q) => $q->where('user_id', $user->id))->whereDoesntHave('mailboxes', fn ($q) => $mailbox($q)->whereNotNull('archived_at')),
        };
    }

    private function render(Request $request, string $folder, ?Letter $selected = null): Response
    {
        abort_unless(in_array($folder, ['inbox', 'sent', 'drafts', 'starred', 'archive', 'dispositions', 'dispositions-out', 'in-progress', 'completed']), 404);
        $request->validate(['q' => ['nullable', 'string', 'max:150'], 'unread' => ['nullable', 'boolean'], 'priority' => ['nullable', 'in:normal,penting,segera'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $user = $request->user();
        $query = $this->query($user, $folder)->with(['mailboxes' => fn ($q) => $q->where('user_id', $user->id), 'recipients' => fn ($q) => $q->where('user_id', $user->id)])->withCount(['attachments' => fn ($q) => $q->whereNull('response_id')]);
        if ($search = $request->string('q')->toString()) {
            $query->where(fn ($q) => $q->where('subject', 'like', '%'.$search.'%')->orWhere('number', 'like', '%'.$search.'%')->orWhere('external_sender', 'like', '%'.$search.'%')->orWhereHas('creator', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))->orWhereHas('registrations', fn ($q) => $q->where('agenda_number', 'like', '%'.$search.'%')));
        }
        if ($request->boolean('unread')) {
            $query->whereHas('recipients', fn ($q) => $q->where('user_id', $user->id)->whereNull('read_at'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('from')) {
            $query->whereDate('letter_date', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('letter_date', '<=', $request->input('to'));
        }
        $letters = $query->latest('created_at')->orderByDesc('id')->paginate(15)->withQueryString()->through(function (Letter $letter): array {
            $mailbox = $letter->mailboxes->first();

            return [...$letter->only('uuid', 'subject', 'number', 'sender_snapshot', 'external_sender', 'status', 'priority', 'confidentiality', 'category', 'sent_at', 'created_at', 'attachments_count'), 'excerpt' => Str::limit($letter->body ?? '', 140), 'unread' => $letter->recipients->contains(fn ($r) => ! $r->read_at), 'starred' => (bool) $mailbox?->starred_at, 'archived' => (bool) $mailbox?->archived_at];
        });
        $counts = [];
        foreach (['inbox', 'sent', 'drafts', 'starred', 'archive', 'dispositions', 'dispositions-out', 'in-progress', 'completed'] as $key) {
            $counts[$key] = $this->query($user, $key)->count();
        }
        $counts['unread'] = $this->query($user, 'inbox')->whereHas('recipients', fn ($q) => $q->where('user_id', $user->id)->whereNull('read_at'))->count();

        return Inertia::render('Mail', ['folder' => $folder, 'letters' => $letters, 'selected' => $selected ? $this->detail($selected, $user) : null, 'counts' => $counts, 'filters' => $request->only('q', 'unread', 'priority', 'from', 'to'), ...$this->directory()]);
    }

    public function directory(): array
    {
        $today = today(config('eoffice.timezone'));
        $currentAssignments = fn ($q) => $q->where('start_at', '<=', $today)
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', $today));
        $directory = User::with([
            'unit:id,name',
            'assignments' => fn ($q) => $currentAssignments($q)
                ->whereHas('position', fn ($q) => $q->where('active', true))
                ->orderBy('position_id'),
            'assignments.position:id,name,unit_id',
            'assignments.position.unit:id,name',
        ])->where('active', true)->orderBy('name')->get(['id', 'name', 'email', 'unit_id'])
            ->map(fn (User $user): array => [
                ...$user->only('id', 'name', 'email', 'unit_id'),
                'unit' => $user->unit?->only('id', 'name'),
                'positions' => $user->assignments->map(fn (PositionAssignment $assignment): array => [
                    ...$assignment->position->only('id', 'name', 'unit_id'),
                    'unit' => $assignment->position->unit?->only('id', 'name'),
                ])->unique('id')->values(),
            ]);

        return [
            'categories' => LetterCategory::where('active', true)->orderBy('sort')->get(['id', 'name']),
            'directory' => $directory,
            'positions' => Position::with(['assignments' => $currentAssignments])->where('active', true)->orderBy('id')->get(),
            'actions' => DispositionAction::where('active', true)->orderBy('sort')->get(['id', 'code', 'name']),
        ];
    }

    private function detail(Letter $letter, User $user): array
    {
        $letter->load(['registrations.unit', 'mailboxes' => fn ($q) => $q->where('user_id', $user->id)]);
        $dispositions = $letter->dispositions()->where(fn ($q) => $q->where('created_by', $user->id)->orWhereHas('recipients', fn ($q) => $q->where('user_id', $user->id)))->with(['recipients' => function ($q) use ($user) {
            $q->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhereHas('disposition', fn ($q) => $q->where('created_by', $user->id));
            })->with(['responses.attachments']);
        }])->latest()->get();
        $visibleDispositionIds = $dispositions->pluck('id');
        $activities = $letter->activities()->where(function ($q) use ($user, $visibleDispositionIds) {
            $q->where('resource_type', Letter::class)->orWhere('actor_id', $user->id)->orWhere(function ($q) use ($visibleDispositionIds) {
                $q->where('resource_type', Disposition::class)->whereIn('resource_id', $visibleDispositionIds);
            });
        })->oldest()->limit(200)->get(['id', 'action', 'actor_snapshot', 'created_at']);
        $attachments = $letter->attachments()->whereNull('response_id')->get(['uuid', 'original_name', 'mime', 'size', 'scan_status']);
        $dispositions->each(function ($disposition): void {
            $disposition->recipients->each(function ($recipient): void {
                $recipient->responses->each(fn ($response) => $response->attachments->makeHidden(['storage_key', 'checksum']));
            });
        });
        $mailbox = $letter->mailboxes->first();

        return [...$letter->only('uuid', 'subject', 'number', 'letter_date', 'body', 'priority', 'confidentiality', 'category', 'status', 'sender_snapshot', 'external_sender', 'origin_type', 'sent_at', 'created_at', 'draft_recipients', 'idempotency_key'), 'mine' => $letter->created_by === $user->id, 'sender_id' => $letter->created_by, 'starred' => (bool) $mailbox?->starred_at, 'archived' => (bool) $mailbox?->archived_at, 'attachments' => $attachments, 'registrations' => $letter->registrations, 'dispositions' => $dispositions, 'activities' => $activities, 'deliveries' => $letter->deliveries()->where(fn ($q) => $q->where('actor_id', $user->id)->orWhereHas('recipients', fn ($q) => $q->where('user_id', $user->id)))->with('recipients')->get(), 'can' => ['edit' => $user->can('update', $letter), 'forward' => $user->can('forward', $letter), 'reply' => $user->can('reply', $letter), 'disposition' => $user->can('dispositions.create') && $letter->status === 'sent']];
    }
}
