<?php

namespace App\Policies;

use App\Models\Letter;
use App\Models\User;

class LetterPolicy
{
    public function view(User $user, Letter $letter): bool
    {
        return $user->active && Letter::accessibleTo($user)->whereKey($letter->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->active && $user->can('letters.create');
    }

    public function update(User $user, Letter $letter): bool
    {
        return $user->active && $user->can('letters.create') && $letter->created_by === $user->id && $letter->status === 'draft';
    }

    public function send(User $user, Letter $letter): bool
    {
        return $this->update($user, $letter) && $user->can('letters.send');
    }

    public function forward(User $user, Letter $letter): bool
    {
        return $this->view($user, $letter) && $letter->status === 'sent' && $user->can('letters.forward') && $letter->confidentiality !== 'rahasia';
    }

    public function reply(User $user, Letter $letter): bool
    {
        return $this->view($user, $letter) && $letter->status === 'sent' && $user->can('letters.reply');
    }

    public function archive(User $user, Letter $letter): bool
    {
        return $this->view($user, $letter) && $user->can('letters.archive_own');
    }

    public function delete(User $user, Letter $letter): bool
    {
        return $this->update($user, $letter);
    }
}
