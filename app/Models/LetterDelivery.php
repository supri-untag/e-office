<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['letter_id', 'actor_id', 'kind', 'note', 'idempotency_key'])]
class LetterDelivery extends Model
{
    use HasFactory;

    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(LetterRecipient::class, 'delivery_id');
    }
}
