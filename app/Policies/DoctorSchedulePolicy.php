<?php

namespace App\Policies;

use App\Models\DoctorSchedule;
use App\Models\User;

class DoctorSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador', 'Medico', 'Secretaria']);
    }

    public function view(User $user, DoctorSchedule $doctorSchedule): bool
    {
        if ($user->hasRole(['Administrador', 'Registrador', 'Secretaria'])) {
            return true;
        }

        if ($user->hasRole('Medico')) {
            return $user->doctor_id === $doctorSchedule->doctor_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrador');
    }

    public function update(User $user, DoctorSchedule $doctorSchedule): bool
    {
        return $user->hasRole('Administrador');
    }

    public function delete(User $user, DoctorSchedule $doctorSchedule): bool
    {
        return $user->hasRole('Administrador');
    }
}
