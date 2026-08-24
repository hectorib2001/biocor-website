<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\Appointments\Form;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class AppointmentsCrudTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_registrador_can_create_an_appointment_with_a_service(): void
    {
        $this->loginAs('Registrador');

        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', ['patient_id' => $patient->id, 'doctor_id' => $doctor->id]);
        $this->assertDatabaseHas('appointment_services', ['service_id' => $service->id]);
    }

    public function test_overlapping_appointment_for_the_same_doctor_is_rejected(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $slot = now()->addDay()->setTime(10, 0);

        Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => $slot,
            'estimated_duration_minutes' => 30,
        ]);

        $patient = Patient::factory()->create();
        $service = Service::factory()->create();

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', $slot->copy()->addMinutes(15)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->call('save')
            ->assertHasErrors('scheduled_at');
    }

    public function test_non_overlapping_back_to_back_appointment_is_accepted(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $slot = now()->addDay()->setTime(10, 0);

        Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => $slot,
            'estimated_duration_minutes' => 30,
        ]);

        $patient = Patient::factory()->create();
        $service = Service::factory()->create();

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', $slot->copy()->addMinutes(30)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_booking_outside_doctor_hours_saves_and_flashes_a_warning(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => true,
        ]);

        $patient = Patient::factory()->create();
        $service = Service::factory()->create();

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', $monday->copy()->setTime(18, 0)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', ['patient_id' => $patient->id, 'doctor_id' => $doctor->id]);
        $this->assertNotNull(session('warning'));
    }

    public function test_booking_inside_doctor_hours_does_not_flash_a_warning(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $monday = Carbon::parse('next monday');

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => $monday->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => true,
        ]);

        $patient = Patient::factory()->create();
        $service = Service::factory()->create();

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', $monday->copy()->setTime(10, 0)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(session('warning'));
    }

    public function test_referral_pct_and_name_persist_when_has_referral_is_checked(): void
    {
        $this->loginAs('Registrador');

        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->set('has_referral', true)
            ->set('referral_pct', 15)
            ->set('referral_name', 'Dra. Externa')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->id,
            'referral_pct' => 15,
            'referral_name' => 'Dra. Externa',
        ]);
    }

    public function test_referral_pct_is_required_when_has_referral_is_checked(): void
    {
        $this->loginAs('Registrador');

        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->set('has_referral', true)
            ->set('referral_pct', '')
            ->call('save')
            ->assertHasErrors('referral_pct');
    }

    public function test_referral_is_cleared_when_has_referral_is_unchecked(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();

        $appointment = Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'referral_pct' => 15,
            'referral_name' => 'Dra. Externa',
        ]);
        $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => $service->price,
            'notes' => '',
        ]);

        Livewire::test(Form::class, ['appointment' => $appointment])
            ->assertSet('has_referral', true)
            ->set('has_referral', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'referral_pct' => null,
            'referral_name' => null,
        ]);
    }

    public function test_medico_cannot_edit_another_doctors_appointment(): void
    {
        $ownDoctor = Doctor::factory()->create();
        $otherDoctor = Doctor::factory()->create();

        $this->loginAs('Medico', ['doctor_id' => $ownDoctor->id]);

        $appointment = Appointment::factory()->create(['doctor_id' => $otherDoctor->id]);

        $this->get(route('panel.appointments.edit', $appointment))->assertForbidden();
    }
}
