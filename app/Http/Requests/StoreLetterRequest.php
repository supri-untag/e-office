<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('letters.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'intent' => ['required', Rule::in(['draft', 'send'])], 'idempotency_key' => ['required', 'uuid'],
            'subject' => ['required', 'string', 'max:255'], 'body' => ['nullable', 'string', 'max:100000'],
            'number' => ['nullable', 'string', 'max:255'], 'letter_date' => ['nullable', 'date'],
            'category' => ['required', 'string', 'max:80', Rule::exists('letter_categories', 'name')->where('active', true)], 'priority' => ['required', Rule::in(['normal', 'penting', 'segera'])], 'confidentiality' => ['required', Rule::in(['biasa', 'terbatas', 'rahasia'])],
            'recipient_ids' => ['nullable', 'array', 'max:100'], 'recipient_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('active', true)],
            'cc_ids' => ['nullable', 'array', 'max:100'], 'cc_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('active', true)],
            'position_ids' => ['nullable', 'array', 'max:50'], 'position_ids.*' => ['integer', 'distinct', Rule::exists('positions', 'id')->where('active', true)],
            'reply_to_uuid' => ['nullable', 'uuid'],
            'attachments' => ['nullable', 'array', 'max:10'], 'attachments.*' => ['file', 'mimes:pdf,docx,xlsx,jpg,jpeg,png', 'extensions:pdf,docx,xlsx,jpg,jpeg,png', 'max:'.config('eoffice.max_attachment_kb')],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('intent') !== 'send') {
                return;
            }
            if (! $this->user()->can('letters.send')) {
                abort(403);
            }
            if (! $this->input('recipient_ids') && ! $this->input('position_ids')) {
                $validator->errors()->add('recipient_ids', 'Pilih minimal satu penerima.');
            }
            $existing = $this->route('letter');
            if (! trim((string) $this->input('body')) && ! $this->hasFile('attachments') && ! $existing?->attachments()->exists()) {
                $validator->errors()->add('body', 'Isi pengantar atau lampiran wajib diisi.');
            }
        }];
    }

    public function messages(): array
    {
        return ['subject.required' => 'Perihal wajib diisi.', 'recipient_ids.*.exists' => 'Penerima harus merupakan akun aktif.', 'attachments.*.mimes' => 'Gunakan berkas PDF, DOCX, XLSX, JPG, atau PNG.', 'attachments.*.max' => 'Ukuran setiap berkas maksimal 20 MB.'];
    }
}
