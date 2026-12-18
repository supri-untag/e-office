<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['letter_id', 'created_by', 'parent_recipient_id', 'depth', 'instruction', 'creator_snapshot', 'idempotency_key', 'issued_at'])]
class Disposition extends Model
{
    use HasFactory;
    use HasUuids;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return ['creator_snapshot' => 'array', 'issued_at' => 'datetime'];
    }

    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parentRecipient(): BelongsTo
    {
        return $this->belongsTo(DispositionRecipient::class, 'parent_recipient_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(DispositionRecipient::class);
    }
}
