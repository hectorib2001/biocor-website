<?php

namespace App\Policies;

use App\Models\Attention;
use App\Models\User;

class AttentionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Medico']);
    }

    public function view(User $user, Attention $attention): bool
    {
        if ($user->hasRole('Administrador')) {
            return true;
        }

        return $user->hasRole('Medico') && $user->doctor_id === $attention->doctor_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Medico');
    }

    public function update(User $user, Attention $attention): bool
    {
        return $user->hasRole('Medico') && $user->doctor_id === $attention->doctor_id;
    }

    public function delete(User $user, Attention $attention): bool
    {
        return false;
    }
}
