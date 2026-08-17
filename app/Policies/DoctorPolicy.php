<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\User;

class DoctorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador', 'Medico']);
    }

    public function view(User $user, Doctor $doctor): bool
    {
        if ($user->hasRole(['Administrador', 'Registrador'])) {
            return true;
        }

        if ($user->hasRole('Medico')) {
            return $user->doctor_id === $doctor->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrador');
    }

    public function update(User $user, Doctor $doctor): bool
    {
        return $user->hasRole('Administrador');
    }

    public function delete(User $user, Doctor $doctor): bool
    {
        return false;
    }
}
