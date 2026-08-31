<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\Attentions\Capture;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorServiceRate;
use App\Models\RevenueSplit;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class RevenueSplitTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_configured_rate_applies_when_completing_a_study(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 200]);

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'STUDY',
            'service_id' => $service->id,
            'doctor_pct' => 60,
            'clinic_pct' => 40,
            'referral_pct' => 0,
        ]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 200,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->assertSet('doctor_pct', 60.0)
            ->assertSet('clinic_pct', 40.0)
            ->assertSet('referral_pct', 0.0)
            ->call('save', true)
            ->assertHasNoErrors();

        $split = RevenueSplit::where('appointment_service_id', $appointmentService->id)->firstOrFail();

        $this->assertSame('120.00', $split->doctor_amount);
        $this->assertSame('80.00', $split->clinic_amount);
        $this->assertSame('0.00', $split->referral_amount);
        $this->assertSame($doctor->id, $split->doctor_id);
        $this->assertSame($service->id, $split->service_id);
    }

    public function test_manual_override_wins_over_configured_rate(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 200]);

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'STUDY',
            'service_id' => $service->id,
            'doctor_pct' => 60,
            'clinic_pct' => 40,
            'referral_pct' => 0,
        ]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 200,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->set('doctor_pct', 70)
            ->set('clinic_pct', 20)
            ->set('referral_pct', 10)
            ->set('referral_name', 'Dr. Externo')
            ->call('save', true)
            ->assertHasNoErrors();

        $split = RevenueSplit::where('appointment_service_id', $appointmentService->id)->firstOrFail();

        $this->assertSame('140.00', $split->doctor_amount);
        $this->assertSame('40.00', $split->clinic_amount);
        $this->assertSame('20.00', $split->referral_amount);
        $this->assertSame('Dr. Externo', $split->referral_name);
    }

    public function test_no_configured_rate_requires_manual_entry_summing_to_100(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 100]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 100,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->assertSet('doctor_pct', 0.0)
            ->call('save', true)
            ->assertHasErrors('doctor_pct');

        $this->assertDatabaseCount('revenue_splits', 0);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->set('doctor_pct', 80)
            ->set('clinic_pct', 20)
            ->set('referral_pct', 0)
            ->call('save', true)
            ->assertHasNoErrors();

        $this->assertDatabaseCount('revenue_splits', 1);
    }

    public function test_completing_twice_does_not_duplicate_the_ledger_row(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 100]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 100,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->set('doctor_pct', 50)
            ->set('clinic_pct', 50)
            ->set('referral_pct', 0)
            ->call('save', true)
            ->assertHasNoErrors();

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->set('doctor_pct', 60)
            ->set('clinic_pct', 40)
            ->set('referral_pct', 0)
            ->call('save', true)
            ->assertHasNoErrors();

        $this->assertDatabaseCount('revenue_splits', 1);
        $split = RevenueSplit::where('appointment_service_id', $appointmentService->id)->firstOrFail();
        $this->assertSame('60.00', $split->doctor_pct);
    }

    public function test_appointment_referral_scales_doctor_and_clinic_from_configured_rate(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 200]);

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'STUDY',
            'service_id' => $service->id,
            'doctor_pct' => 60,
            'clinic_pct' => 40,
            'referral_pct' => 0,
        ]);

        $appointment = Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'referral_pct' => 15,
            'referral_name' => 'Dra. Externa',
        ]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 200,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->assertSet('doctor_pct', 51.0)
            ->assertSet('clinic_pct', 34.0)
            ->assertSet('referral_pct', 15.0)
            ->assertSet('referral_name', 'Dra. Externa')
            ->call('save', true)
            ->assertHasNoErrors();

        $split = RevenueSplit::where('appointment_service_id', $appointmentService->id)->firstOrFail();

        $this->assertSame('102.00', $split->doctor_amount);
        $this->assertSame('68.00', $split->clinic_amount);
        $this->assertSame('30.00', $split->referral_amount);
        $this->assertSame('Dra. Externa', $split->referral_name);
    }

    public function test_appointment_referral_with_no_configured_rate_leaves_doctor_and_clinic_at_zero(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 100]);

        $appointment = Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'referral_pct' => 20,
            'referral_name' => 'Dr. Externo',
        ]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 100,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->assertSet('doctor_pct', 0.0)
            ->assertSet('clinic_pct', 0.0)
            ->assertSet('referral_pct', 20.0)
            ->call('save', true)
            ->assertHasErrors('doctor_pct');
    }

    public function test_appointment_without_referral_behaves_as_before(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 200]);

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'STUDY',
            'service_id' => $service->id,
            'doctor_pct' => 60,
            'clinic_pct' => 40,
            'referral_pct' => 0,
        ]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 200,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->assertSet('doctor_pct', 60.0)
            ->assertSet('clinic_pct', 40.0)
            ->assertSet('referral_pct', 0.0);
    }

    public function test_staff_can_still_override_the_appointment_driven_referral_prefill(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 200]);

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'STUDY',
            'service_id' => $service->id,
            'doctor_pct' => 60,
            'clinic_pct' => 40,
            'referral_pct' => 0,
        ]);

        $appointment = Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'referral_pct' => 15,
            'referral_name' => 'Dra. Externa',
        ]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 200,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->set('doctor_pct', 70)
            ->set('clinic_pct', 20)
            ->set('referral_pct', 10)
            ->set('referral_name', 'Otro referido')
            ->call('save', true)
            ->assertHasNoErrors();

        $split = RevenueSplit::where('appointment_service_id', $appointmentService->id)->firstOrFail();

        $this->assertSame('20.00', $split->referral_amount);
        $this->assertSame('Otro referido', $split->referral_name);
    }

    public function test_split_amounts_always_sum_exactly_to_price_despite_rounding(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        $service = Service::factory()->create(['category' => 'STUDY', 'price' => 99.99]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 99.99,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->set('doctor_pct', 33.33)
            ->set('clinic_pct', 33.33)
            ->set('referral_pct', 33.34)
            ->call('save', true)
            ->assertHasNoErrors();

        $split = RevenueSplit::where('appointment_service_id', $appointmentService->id)->firstOrFail();

        $this->assertSame('33.33', $split->doctor_amount);
        $this->assertSame('33.33', $split->clinic_amount);
        $this->assertSame('33.33', $split->referral_amount);
    }

    public function test_consultation_rate_is_doctor_wide_regardless_of_specific_service(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'CONSULTATION',
            'service_id' => null,
            'doctor_pct' => 65,
            'clinic_pct' => 35,
            'referral_pct' => 0,
        ]);

        $consultationService = Service::factory()->create(['category' => 'CONSULTATION', 'price' => 150]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $consultationService->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 150,
            'notes' => '',
        ]);

        Livewire::test(Capture::class, ['appointmentService' => $appointmentService])
            ->assertSet('doctor_pct', 65.0)
            ->assertSet('clinic_pct', 35.0);
    }
}
