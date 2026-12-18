<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['actor_id', 'action', 'resource_type', 'resource_id', 'letter_id', 'actor_snapshot'])]
class AuditLog extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['actor_snapshot' => 'array'];
    }
}
