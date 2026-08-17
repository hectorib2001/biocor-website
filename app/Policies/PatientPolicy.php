<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador', 'Medico']);
    }

    public function view(User $user, Patient $patient): bool
    {
        if ($user->hasRole(['Administrador', 'Registrador'])) {
            return true;
        }

        if ($user->hasRole('Medico')) {
            return $patient->appointments()->where('doctor_id', $user->doctor_id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador']);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->hasRole(['Administrador', 'Registrador']);
    }

    public function delete(User $user, Patient $patient): bool
    {
        // Patients are never hard-deleted, only deactivated via update().
        return false;
    }
}
