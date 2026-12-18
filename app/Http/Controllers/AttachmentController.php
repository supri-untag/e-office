<?php

namespace App\Http\Controllers;

use App\Models\LetterAttachment;
use App\Services\ActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function show(Request $request, LetterAttachment $attachment, ActivityService $activity): StreamedResponse
    {
        Gate::authorize('view', $attachment->letter);
        if ($attachment->response_id) {
            $recipient = $attachment->response->recipient;
            abort_unless($recipient->user_id === $request->user()->id || $recipient->disposition->created_by === $request->user()->id, 403);
        }
        abort_unless(in_array($attachment->scan_status, ['clean', 'validated']), 423);
        abort_if(app()->isProduction() && $attachment->scan_status !== 'clean', 423);
        abort_unless(Storage::disk('local')->exists($attachment->storage_key), 404);
        $activity->record($request->user(), 'Lampiran diakses', $attachment->letter, $attachment->letter);
        $headers = ['Content-Type' => $attachment->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "sandbox; default-src 'none'; style-src 'unsafe-inline'"];
        if ($request->boolean('preview') && in_array($attachment->mime, ['application/pdf', 'image/jpeg', 'image/png'])) {
            return Storage::disk('local')->response($attachment->storage_key, $attachment->original_name, $headers);
        }

        return Storage::disk('local')->download($attachment->storage_key, $attachment->original_name, $headers);
    }
}
