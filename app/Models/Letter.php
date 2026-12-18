<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['created_by', 'origin_type', 'external_sender', 'sender_snapshot', 'number', 'letter_date', 'subject', 'body', 'category', 'priority', 'confidentiality', 'status', 'reply_to_id', 'idempotency_key', 'sent_at', 'draft_recipients'])]
class Letter extends Model
{
    protected $attributes = ['status' => 'draft'];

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
        return ['draft_recipients' => 'array', 'sender_snapshot' => 'array', 'letter_date' => 'date', 'sent_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'reply_to_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(LetterDelivery::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(LetterRecipient::class);
    }

    public function mailboxes(): HasMany
    {
        return $this->hasMany(LetterMailbox::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LetterAttachment::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(LetterRegistration::class);
    }

    public function dispositions(): HasMany
    {
        return $this->hasMany(Disposition::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $query->where('status', '!=', 'deleted')->where(function ($query) use ($user) {
            $query->where(function ($query) use ($user) {
                $query->whereRaw('1 = ?', [$user->can('letters.view_own') ? 1 : 0])->where('created_by', $user->id);
            })->orWhere(function ($query) use ($user) {
                $query->whereRaw('1 = ?', [$user->can('letters.view_own') ? 1 : 0])->where('status', 'sent')->whereHas('recipients', fn ($q) => $q->where('user_id', $user->id));
            });
            if ($user->can('officer.view_register') && $user->unit_id) {
                $query->orWhereHas('registrations', fn ($q) => $q->where('unit_id', $user->unit_id));
            }
        });
    }
}
