<?php

namespace App\Http\Requests;

use App\Models\DispositionAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDispositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('dispositions.create') ?? false) && $this->user()->can('view', $this->route('letter'));
    }

    public function rules(): array
    {
        return ['idempotency_key' => ['required', 'uuid'], 'instruction' => ['nullable', 'string', 'max:10000'], 'parent_recipient_id' => ['nullable', 'integer'], 'recipients' => ['required', 'array', 'min:1', 'max:50'], 'recipients.*.user_id' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where('active', true)], 'recipients.*.actions' => ['required', 'array', 'min:1'], 'recipients.*.actions.*' => ['required', 'integer', Rule::exists('disposition_actions', 'id')->where('active', true)], 'recipients.*.instruction' => ['nullable', 'string', 'max:10000'], 'recipients.*.due_at' => ['nullable', 'date', 'after_or_equal:today']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $other = DispositionAction::where('code', 'DSP-09')->value('id');
            foreach ($this->input('recipients', []) as $index => $recipient) {
                if (in_array($other, $recipient['actions']) && ! trim(($recipient['instruction'] ?? '').($this->input('instruction') ?? ''))) {
                    $validator->errors()->add('recipients.'.$index.'.instruction', 'Instruksi wajib diisi untuk tindakan Lainnya.');
                }
            }
        }];
    }
}
