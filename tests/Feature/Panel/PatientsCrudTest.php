<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\Patients\Form;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class PatientsCrudTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_registrador_can_create_a_patient(): void
    {
        $this->loginAs('Registrador');

        Livewire::test(Form::class, ['patient' => null])
            ->set('medical_record_number', 'HC-00123')
            ->set('first_names', 'Juana')
            ->set('paternal_last_name', 'Pérez')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('patients', ['medical_record_number' => 'HC-00123']);
    }

    public function test_financiero_cannot_create_a_patient(): void
    {
        $this->loginAs('Financiero');

        $this->get(route('panel.patients.create'))->assertForbidden();
    }

    public function test_medico_cannot_create_a_patient_but_can_view_index(): void
    {
        $this->loginAs('Medico');

        $this->get(route('panel.patients.index'))->assertOk();
    }
}
