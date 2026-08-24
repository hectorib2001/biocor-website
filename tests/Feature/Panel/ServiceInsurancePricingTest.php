<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\Appointments\Form;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Doctor;
use App\Models\Insurance;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ServiceInsurancePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class ServiceInsurancePricingTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_price_for_returns_base_price_without_insurance(): void
    {
        $service = Service::factory()->create(['price' => 100]);

        $this->assertSame(100.0, $service->priceFor(null));
    }

    public function test_price_for_returns_override_when_configured(): void
    {
        $service = Service::factory()->create(['price' => 100]);
        $insurance = Insurance::factory()->create();

        ServiceInsurancePrice::create([
            'service_id' => $service->id,
            'insurance_id' => $insurance->id,
            'price' => 70,
        ]);

        $this->assertSame(70.0, $service->priceFor($insurance->id));
    }

    public function test_price_for_falls_back_to_base_price_when_no_override_exists(): void
    {
        $service = Service::factory()->create(['price' => 100]);
        $insurance = Insurance::factory()->create();

        $this->assertSame(100.0, $service->priceFor($insurance->id));
    }

    public function test_creating_appointment_service_with_insurance_snapshots_insurance_price(): void
    {
        $this->loginAs('Registrador');

        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create(['price' => 100]);
        $insurance = Insurance::factory()->create();

        ServiceInsurancePrice::create([
            'service_id' => $service->id,
            'insurance_id' => $insurance->id,
            'price' => 65,
        ]);

        Livewire::test(Form::class, ['appointment' => null])
            ->set('patient_id', $patient->id)
            ->set('doctor_id', $doctor->id)
            ->set('scheduled_at', now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'))
            ->set('estimated_duration_minutes', 30)
            ->set('services.0.service_id', $service->id)
            ->set('services.0.insurance_id', $insurance->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointment_services', [
            'service_id' => $service->id,
            'insurance_id' => $insurance->id,
            'price' => 65,
        ]);
    }

    public function test_editing_a_lines_insurance_resyncs_price(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create(['price' => 100]);
        $insurance = Insurance::factory()->create();

        ServiceInsurancePrice::create([
            'service_id' => $service->id,
            'insurance_id' => $insurance->id,
            'price' => 65,
        ]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 100,
            'notes' => 'original',
        ]);

        Livewire::test(Form::class, ['appointment' => $appointment])
            ->set('services.0.insurance_id', $insurance->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('65.00', $appointmentService->fresh()->price);
    }

    public function test_editing_unrelated_field_does_not_alter_an_unchanged_lines_price(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create(['price' => 100]);

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointmentService = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => 100,
            'notes' => 'original',
        ]);

        // Catalog price changes after booking — must not retroactively alter this booking.
        $service->update(['price' => 500]);

        Livewire::test(Form::class, ['appointment' => $appointment])
            ->set('services.0.notes', 'updated notes')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('100.00', $appointmentService->fresh()->price);
        $this->assertSame('updated notes', $appointmentService->fresh()->notes);
    }

    public function test_paid_toggle_persists(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => $service->price,
            'notes' => '',
        ]);

        Livewire::test(Form::class, ['appointment' => $appointment])
            ->set('services.0.paid', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointment_services', [
            'appointment_id' => $appointment->id,
            'paid' => true,
        ]);
    }

    public function test_coaseguro_amount_and_paid_persist_when_insured(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();
        $insurance = Insurance::factory()->create();

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'insurance_id' => $insurance->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => $service->price,
            'notes' => '',
        ]);

        Livewire::test(Form::class, ['appointment' => $appointment])
            ->set('services.0.coaseguro_amount', 45.50)
            ->set('services.0.coaseguro_paid', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointment_services', [
            'appointment_id' => $appointment->id,
            'coaseguro_amount' => 45.50,
            'coaseguro_paid' => true,
        ]);
    }

    public function test_coaseguro_is_cleared_when_insurance_is_removed(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();
        $insurance = Insurance::factory()->create();

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'insurance_id' => $insurance->id,
            'status' => 'pending',
            'estimated_duration_minutes' => 30,
            'price' => $service->price,
            'notes' => '',
            'coaseguro_amount' => 30,
            'coaseguro_paid' => true,
        ]);

        Livewire::test(Form::class, ['appointment' => $appointment])
            ->set('services.0.insurance_id', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointment_services', [
            'appointment_id' => $appointment->id,
            'insurance_id' => null,
            'coaseguro_amount' => null,
            'coaseguro_paid' => false,
        ]);
    }

    public function test_completed_service_line_cannot_be_removed_from_appointment(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create();
        $otherService = Service::factory()->create();

        $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id]);
        $completed = $appointment->appointmentServices()->create([
            'service_id' => $service->id,
            'status' => 'completed',
            'estimated_duration_minutes' => 30,
            'price' => $service->price,
            'notes' => '',
        ]);

        Livewire::test(Form::class, ['appointment' => $appointment])
            ->set('services', [
                ['id' => null, 'service_id' => $otherService->id, 'insurance_id' => null, 'notes' => '', 'paid' => false, 'status' => 'pending'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointment_services', ['id' => $completed->id]);
    }
}
