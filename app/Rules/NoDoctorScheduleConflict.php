<?php

namespace App\Rules;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Ensures a proposed appointment slot doesn't overlap another active
 * appointment for the same doctor. Overlap is compared in PHP (Carbon)
 * rather than SQL so it behaves the same on SQLite (dev) and MySQL/Postgres.
 */
class NoDoctorScheduleConflict implements ValidationRule
{
    public function __construct(
        protected ?int $doctorId,
        protected int $durationMinutes = 30,
        protected ?int $ignoreAppointmentId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->doctorId || ! $value) {
            return;
        }

        $start = Carbon::parse($value);
        $end = $start->copy()->addMinutes($this->durationMinutes);

        $sameDayAppointments = Appointment::query()
            ->where('doctor_id', $this->doctorId)
            ->whereDate('scheduled_at', $start->toDateString())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->where('status', '!=', AppointmentStatus::NoShow->value)
            ->when($this->ignoreAppointmentId, fn ($query) => $query->whereKeyNot($this->ignoreAppointmentId))
            ->get(['id', 'scheduled_at', 'estimated_duration_minutes']);

        foreach ($sameDayAppointments as $existing) {
            $existingStart = $existing->scheduled_at;
            $existingEnd = $existingStart->copy()->addMinutes($existing->estimated_duration_minutes ?? 30);

            if ($existingStart->lt($end) && $existingEnd->gt($start)) {
                $fail('El médico ya tiene una cita agendada que se superpone con este horario.');

                return;
            }
        }
    }
}
