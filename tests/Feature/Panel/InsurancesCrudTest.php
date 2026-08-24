<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\Insurances\Form;
use App\Models\Insurance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class InsurancesCrudTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_administrador_can_create_an_insurance(): void
    {
        $this->loginAs('Administrador');

        Livewire::test(Form::class, ['insurance' => null])
            ->set('name', 'Seguro Salud SA')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('insurances', ['name' => 'Seguro Salud SA', 'active' => true]);
    }

    public function test_duplicate_insurance_name_fails_validation(): void
    {
        $this->loginAs('Administrador');

        Insurance::factory()->create(['name' => 'Seguro Salud SA']);

        Livewire::test(Form::class, ['insurance' => null])
            ->set('name', 'Seguro Salud SA')
            ->call('save')
            ->assertHasErrors('name');
    }

    public function test_registrador_cannot_access_insurance_create_route(): void
    {
        $this->loginAs('Registrador');

        $this->get(route('panel.insurances.create'))->assertForbidden();
    }
}
