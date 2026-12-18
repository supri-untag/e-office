<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['disposition_id', 'delivery_recipient_id', 'user_id', 'recipient_snapshot', 'actions', 'instruction', 'status', 'due_at', 'read_at', 'completed_at'])]
class DispositionRecipient extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['recipient_snapshot' => 'array', 'actions' => 'array', 'due_at' => 'datetime', 'read_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function disposition(): BelongsTo
    {
        return $this->belongsTo(Disposition::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(DispositionResponse::class, 'recipient_id');
    }
}
