<?php

namespace App\Services;

use App\Models\DispositionResponse;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AttachmentService
{
    public function store(Letter $letter, User $user, array $files, ?DispositionResponse $response = null): void
    {
        $total = (int) $letter->attachments()->sum('size') + collect($files)->sum(fn (UploadedFile $file) => $file->getSize());
        if ($total > config('eoffice.max_total_bytes')) {
            throw ValidationException::withMessages(['attachments' => 'Total lampiran maksimal 50 MB per surat.']);
        }
        foreach ($files as $file) {
            $this->scan($file);
        }
        $paths = [];
        try {
            foreach ($files as $file) {
                $path = $file->store('letters/'.$letter->uuid, 'local');
                if (! $path) {
                    throw ValidationException::withMessages(['attachments' => 'Lampiran gagal disimpan. Silakan coba kembali.']);
                }
                $paths[] = $path;
                $letter->attachments()->create(['response_id' => $response?->id, 'uploaded_by' => $user->id, 'storage_key' => $path, 'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 240), 'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'checksum' => hash_file('sha256', $file->getRealPath()), 'scan_status' => config('eoffice.scanner') ? 'clean' : 'validated']);
            }
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }
    }

    private function scan(UploadedFile $file): void
    {
        if ($file->getMimeType() === 'application/pdf') {
            $contents = file_get_contents($file->getRealPath());
            if (! str_starts_with($contents, '%PDF-') || preg_match('~/(JavaScript|JS|Launch|EmbeddedFile|OpenAction|AA|Encrypt)\b~i', $contents)) {
                throw ValidationException::withMessages(['attachments' => 'PDF berisi konten aktif atau terenkripsi dan tidak dapat diterima.']);
            }
        }
        if (config('eoffice.scanner')) {
            $result = Process::timeout(45)->run([config('eoffice.scanner'), '--no-summary', $file->getRealPath()]);
            if (! $result->successful()) {
                throw ValidationException::withMessages(['attachments' => 'Berkas ditolak atau layanan pemindaian belum tersedia.']);
            }

            return;
        }
        if (app()->isProduction()) {
            throw ValidationException::withMessages(['attachments' => 'Pemindaian berkas harus dikonfigurasi sebelum unggahan produksi.']);
        }

    }
}
