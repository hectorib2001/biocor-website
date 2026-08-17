<?php

namespace Tests\Feature\Panel;

use App\Models\AuditLog;
use App\Models\Doctor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_updating_a_model_writes_an_audit_log_row(): void
    {
        $admin = $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create(['specialty' => 'Cardiología clínica']);

        $doctor->update(['specialty' => 'Arritmias']);

        $log = AuditLog::query()
            ->where('entity', 'Doctor')
            ->where('entity_id', $doctor->id)
            ->where('action', 'updated')
            ->firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Cardiología clínica', $log->old_data['specialty']);
        $this->assertSame('Arritmias', $log->new_data['specialty']);
    }

    public function test_administrador_can_view_audit_log(): void
    {
        $this->loginAs('Administrador');

        $this->get(route('panel.audit-log.index'))->assertOk();
    }

    public function test_non_administrador_cannot_view_audit_log(): void
    {
        $this->loginAs('Registrador');

        $this->get(route('panel.audit-log.index'))->assertForbidden();
    }
}
