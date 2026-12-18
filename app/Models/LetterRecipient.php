<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['letter_id', 'delivery_id', 'user_id', 'role', 'recipient_snapshot', 'delivered_at', 'read_at'])]
class LetterRecipient extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['recipient_snapshot' => 'array', 'delivered_at' => 'datetime', 'read_at' => 'datetime'];
    }

    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(LetterDelivery::class, 'delivery_id');
    }
}
