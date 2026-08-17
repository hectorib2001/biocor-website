<?php

namespace Tests\Feature\Panel;

use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class AgendaOwnershipTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_medico_only_sees_their_own_appointments_in_agenda(): void
    {
        $ownDoctor = Doctor::factory()->create();
        $otherDoctor = Doctor::factory()->create();

        $this->loginAs('Medico', ['doctor_id' => $ownDoctor->id]);

        $ownAppointment = Appointment::factory()->create([
            'doctor_id' => $ownDoctor->id,
            'scheduled_at' => today()->setTime(9, 0),
        ]);

        Appointment::factory()->create([
            'doctor_id' => $otherDoctor->id,
            'scheduled_at' => today()->setTime(9, 30),
        ]);

        $response = $this->get(route('panel.agenda.index', ['date' => today()->toDateString()]));

        $response->assertOk();
        $response->assertSeeText($ownAppointment->patient->fullName());
    }

    public function test_non_medico_cannot_access_agenda(): void
    {
        $this->loginAs('Registrador');

        $this->get(route('panel.agenda.index'))->assertForbidden();
    }
}
