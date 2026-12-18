<?php

namespace App\Policies;

use App\Models\Disposition;
use App\Models\User;

class DispositionPolicy
{
    public function view(User $user, Disposition $disposition): bool
    {
        return $user->active && ($disposition->created_by === $user->id || $disposition->recipients()->where('user_id', $user->id)->exists());
    }
}
