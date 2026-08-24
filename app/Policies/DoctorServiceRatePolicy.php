<?php

namespace App\Policies;

use App\Models\DoctorServiceRate;
use App\Models\User;

class DoctorServiceRatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Financiero']);
    }

    public function view(User $user, DoctorServiceRate $doctorServiceRate): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrador');
    }

    public function update(User $user, DoctorServiceRate $doctorServiceRate): bool
    {
        return $user->hasRole('Administrador');
    }

    public function delete(User $user, DoctorServiceRate $doctorServiceRate): bool
    {
        return false;
    }
}
