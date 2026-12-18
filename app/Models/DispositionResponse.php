<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['recipient_id', 'created_by', 'body', 'review_status', 'review_note', 'reviewed_by', 'reviewed_at'])]
class DispositionResponse extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(DispositionRecipient::class, 'recipient_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LetterAttachment::class, 'response_id');
    }
}
