<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $attributes = ['active' => true];

    /** @use HasFactory<UserFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids, Notifiable, \Spatie\Permission\Traits\HasRoles;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PositionAssignment::class);
    }

    public function snapshot(): array
    {
        $positions = $this->assignments()->where('start_at', '<=', today(config('eoffice.timezone')))->where(fn ($query) => $query->whereNull('end_at')->orWhere('end_at', '>=', today(config('eoffice.timezone'))))->whereHas('position', fn ($query) => $query->where('active', true))->with('position:id,name')->get()->pluck('position.name')->implode(', ');

        return ['name' => $this->name, 'unit' => $this->unit?->name, 'position' => $positions, 'email' => $this->email];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }
}
