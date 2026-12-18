<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['letter_id', 'user_id', 'archived_at', 'starred_at'])]
class LetterMailbox extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['archived_at' => 'datetime', 'starred_at' => 'datetime'];
    }

    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }
}
