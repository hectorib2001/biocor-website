<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador', 'Medico', 'Financiero', 'Secretaria']);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole(['Administrador', 'Registrador', 'Financiero', 'Secretaria'])) {
            return true;
        }

        if ($user->hasRole('Medico')) {
            return $user->doctor_id === $appointment->doctor_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador', 'Secretaria']);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole(['Administrador', 'Registrador', 'Secretaria'])) {
            return true;
        }

        if ($user->hasRole('Medico')) {
            return $user->doctor_id === $appointment->doctor_id;
        }

        return false;
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        // Appointments are never hard-deleted, only cancelled via status update().
        return false;
    }
}
