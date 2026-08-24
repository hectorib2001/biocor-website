<?php

namespace App\Policies;

use App\Models\Insurance;
use App\Models\User;

class InsurancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador', 'Medico', 'Financiero']);
    }

    public function view(User $user, Insurance $insurance): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrador');
    }

    public function update(User $user, Insurance $insurance): bool
    {
        return $user->hasRole('Administrador');
    }

    public function delete(User $user, Insurance $insurance): bool
    {
        return false;
    }
}
