<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\DoctorServiceRates\Form;
use App\Models\Doctor;
use App\Models\DoctorServiceRate;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class DoctorServiceRatesCrudTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_administrador_can_create_a_consultation_rate_without_a_service(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        Livewire::test(Form::class, ['rate' => null])
            ->set('doctor_id', $doctor->id)
            ->set('category', 'CONSULTATION')
            ->set('doctor_pct', 60)
            ->set('clinic_pct', 40)
            ->set('referral_pct', 0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('doctor_service_rates', [
            'doctor_id' => $doctor->id,
            'category' => 'CONSULTATION',
            'service_id' => null,
        ]);
    }

    public function test_administrador_can_create_a_study_rate_with_a_service(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();
        $service = Service::factory()->create(['category' => 'STUDY']);

        Livewire::test(Form::class, ['rate' => null])
            ->set('doctor_id', $doctor->id)
            ->set('category', 'STUDY')
            ->set('service_id', $service->id)
            ->set('doctor_pct', 50)
            ->set('clinic_pct', 50)
            ->set('referral_pct', 0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('doctor_service_rates', [
            'doctor_id' => $doctor->id,
            'category' => 'STUDY',
            'service_id' => $service->id,
        ]);
    }

    public function test_percentages_must_sum_to_100(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        Livewire::test(Form::class, ['rate' => null])
            ->set('doctor_id', $doctor->id)
            ->set('category', 'CONSULTATION')
            ->set('doctor_pct', 50)
            ->set('clinic_pct', 40)
            ->set('referral_pct', 0)
            ->call('save')
            ->assertHasErrors('doctor_pct');
    }

    public function test_cannot_create_a_second_active_consultation_rate_for_the_same_doctor(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'CONSULTATION',
            'service_id' => null,
            'active' => true,
        ]);

        Livewire::test(Form::class, ['rate' => null])
            ->set('doctor_id', $doctor->id)
            ->set('category', 'CONSULTATION')
            ->set('doctor_pct', 70)
            ->set('clinic_pct', 30)
            ->set('referral_pct', 0)
            ->call('save')
            ->assertHasErrors('doctor_id');
    }

    public function test_can_create_new_active_rate_when_previous_one_is_inactive(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        DoctorServiceRate::factory()->create([
            'doctor_id' => $doctor->id,
            'category' => 'CONSULTATION',
            'service_id' => null,
            'active' => false,
        ]);

        Livewire::test(Form::class, ['rate' => null])
            ->set('doctor_id', $doctor->id)
            ->set('category', 'CONSULTATION')
            ->set('doctor_pct', 70)
            ->set('clinic_pct', 30)
            ->set('referral_pct', 0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, DoctorServiceRate::where('doctor_id', $doctor->id)->count());
    }
}
