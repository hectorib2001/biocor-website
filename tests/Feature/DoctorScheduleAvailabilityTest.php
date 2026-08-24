<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleException;
use App\Services\DoctorScheduleAvailability;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorScheduleAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function service(): DoctorScheduleAvailability
    {
        return app(DoctorScheduleAvailability::class);
    }

    public function test_time_within_active_regular_hours_is_available(): void
    {
        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => true,
        ]);

        $this->assertTrue($this->service()->isWithinSchedule($doctor, $monday->copy()->setTime(9, 0), 30));
    }

    public function test_time_outside_regular_hours_is_not_available(): void
    {
        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => true,
        ]);

        $this->assertFalse($this->service()->isWithinSchedule($doctor, $monday->copy()->setTime(18, 0), 30));
    }

    public function test_day_with_no_schedule_row_is_not_available(): void
    {
        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        $this->assertFalse($this->service()->isWithinSchedule($doctor, $monday->copy()->setTime(9, 0), 30));
    }

    public function test_inactive_schedule_row_is_not_available(): void
    {
        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => false,
        ]);

        $this->assertFalse($this->service()->isWithinSchedule($doctor, $monday->copy()->setTime(9, 0), 30));
    }

    public function test_day_off_exception_overrides_regular_hours(): void
    {
        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => true,
        ]);

        DoctorScheduleException::factory()->dayOff()->create([
            'doctor_id' => $doctor->id,
            'date' => $monday->toDateString(),
        ]);

        $this->assertFalse($this->service()->isWithinSchedule($doctor, $monday->copy()->setTime(9, 0), 30));
    }

    public function test_custom_hours_exception_overrides_regular_hours(): void
    {
        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => true,
        ]);

        DoctorScheduleException::factory()->create([
            'doctor_id' => $doctor->id,
            'date' => $monday->toDateString(),
            'start_time' => '18:00',
            'end_time' => '20:00',
        ]);

        // 09:00 fit the regular hours but not the exception's special hours for this date.
        $this->assertFalse($this->service()->isWithinSchedule($doctor, $monday->copy()->setTime(9, 0), 30));
        $this->assertTrue($this->service()->isWithinSchedule($doctor, $monday->copy()->setTime(18, 30), 30));
    }

    public function test_affected_appointments_excludes_cancelled_and_past_and_in_schedule_ones(): void
    {
        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'active' => true,
        ]);

        $inSchedule = Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => $monday->copy()->setTime(9, 0),
            'estimated_duration_minutes' => 30,
            'status' => 'scheduled',
        ]);

        $outsideSchedule = Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => $monday->copy()->setTime(15, 0),
            'estimated_duration_minutes' => 30,
            'status' => 'scheduled',
        ]);

        Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => $monday->copy()->setTime(16, 0),
            'estimated_duration_minutes' => 30,
            'status' => 'cancelled',
        ]);

        Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->subMonth(),
            'estimated_duration_minutes' => 30,
            'status' => 'scheduled',
        ]);

        $affected = $this->service()->affectedAppointments($doctor);

        $this->assertCount(1, $affected);
        $this->assertSame($outsideSchedule->id, $affected->first()->id);
        $this->assertFalse($affected->contains('id', $inSchedule->id));
    }
}
