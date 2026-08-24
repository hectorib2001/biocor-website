<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorScheduleException;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DoctorScheduleAvailability
{
    public function isWithinSchedule(Doctor $doctor, Carbon $start, int $durationMinutes): bool
    {
        $end = $start->copy()->addMinutes($durationMinutes);

        $exception = DoctorScheduleException::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('date', $start->toDateString())
            ->first();

        if ($exception) {
            if ($exception->is_day_off) {
                return false;
            }

            return $this->fitsWithin($start, $end, $exception->start_time, $exception->end_time);
        }

        $schedule = $doctor->schedules()
            ->where('day_of_week', $start->dayOfWeekIso)
            ->where('active', true)
            ->first();

        if (! $schedule) {
            return false;
        }

        return $this->fitsWithin($start, $end, $schedule->start_time, $schedule->end_time);
    }

    /**
     * Future, non-cancelled/no-show appointments for $doctor that fall outside
     * its current effective schedule (recurring weekly hours, or an exception
     * for that specific date if one exists).
     *
     * @return Collection<int, Appointment>
     */
    public function affectedAppointments(Doctor $doctor, ?string $onlyDate = null): Collection
    {
        return Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->where('scheduled_at', '>=', now())
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->when($onlyDate, fn ($query) => $query->whereDate('scheduled_at', $onlyDate))
            ->with('patient')
            ->get()
            ->reject(fn (Appointment $appointment) => $this->isWithinSchedule(
                $doctor,
                $appointment->scheduled_at,
                $appointment->estimated_duration_minutes ?? 30,
            ))
            ->values();
    }

    private function fitsWithin(Carbon $start, Carbon $end, string $scheduleStart, string $scheduleEnd): bool
    {
        $windowStart = Carbon::parse($start->toDateString().' '.$scheduleStart);
        $windowEnd = Carbon::parse($start->toDateString().' '.$scheduleEnd);

        return $start->gte($windowStart) && $end->lte($windowEnd);
    }
}
