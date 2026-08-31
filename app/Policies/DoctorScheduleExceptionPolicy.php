<?php

namespace App\Policies;

use App\Models\DoctorScheduleException;
use App\Models\User;

class DoctorScheduleExceptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Registrador', 'Medico', 'Secretaria']);
    }

    public function view(User $user, DoctorScheduleException $doctorScheduleException): bool
    {
        if ($user->hasRole(['Administrador', 'Registrador', 'Secretaria'])) {
            return true;
        }

        if ($user->hasRole('Medico')) {
            return $user->doctor_id === $doctorScheduleException->doctor_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Medico']);
    }

    public function update(User $user, DoctorScheduleException $doctorScheduleException): bool
    {
        if ($user->hasRole('Administrador')) {
            return true;
        }

        if ($user->hasRole('Medico')) {
            return $user->doctor_id === $doctorScheduleException->doctor_id;
        }

        return false;
    }

    public function delete(User $user, DoctorScheduleException $doctorScheduleException): bool
    {
        return $this->update($user, $doctorScheduleException);
    }
}
