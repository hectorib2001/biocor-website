<?php

namespace Tests\Feature\Panel;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class RoleAccessMatrixTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public static function routeRoleProvider(): array
    {
        return [
            ['panel.dashboard', 'Administrador', true],
            ['panel.dashboard', 'Registrador', true],
            ['panel.dashboard', 'Medico', true],
            ['panel.dashboard', 'Financiero', true],
            ['panel.dashboard', 'Secretaria', true],

            ['panel.users.index', 'Administrador', true],
            ['panel.users.index', 'Registrador', false],
            ['panel.users.index', 'Medico', false],
            ['panel.users.index', 'Financiero', false],
            ['panel.users.index', 'Secretaria', false],

            ['panel.patients.index', 'Administrador', true],
            ['panel.patients.index', 'Registrador', true],
            ['panel.patients.index', 'Medico', true],
            ['panel.patients.index', 'Financiero', false],
            ['panel.patients.index', 'Secretaria', true],

            ['panel.appointments.index', 'Administrador', true],
            ['panel.appointments.index', 'Registrador', true],
            ['panel.appointments.index', 'Financiero', true],
            ['panel.appointments.index', 'Medico', false],
            ['panel.appointments.index', 'Secretaria', true],

            ['panel.agenda.index', 'Medico', true],
            ['panel.agenda.index', 'Administrador', false],
            ['panel.agenda.index', 'Registrador', false],
            ['panel.agenda.index', 'Financiero', false],
            ['panel.agenda.index', 'Secretaria', false],

            ['panel.services.index', 'Administrador', true],
            ['panel.services.index', 'Registrador', true],
            ['panel.services.index', 'Medico', true],
            ['panel.services.index', 'Financiero', true],
            ['panel.services.index', 'Secretaria', false],

            ['panel.audit-log.index', 'Administrador', true],
            ['panel.audit-log.index', 'Registrador', false],
            ['panel.audit-log.index', 'Medico', false],
            ['panel.audit-log.index', 'Financiero', false],
            ['panel.audit-log.index', 'Secretaria', false],

            ['panel.insurances.index', 'Administrador', true],
            ['panel.insurances.index', 'Registrador', true],
            ['panel.insurances.index', 'Medico', true],
            ['panel.insurances.index', 'Financiero', true],
            ['panel.insurances.index', 'Secretaria', false],

            ['panel.doctor-service-rates.index', 'Administrador', true],
            ['panel.doctor-service-rates.index', 'Financiero', true],
            ['panel.doctor-service-rates.index', 'Registrador', false],
            ['panel.doctor-service-rates.index', 'Medico', false],
            ['panel.doctor-service-rates.index', 'Secretaria', false],

            ['panel.financials.index', 'Administrador', true],
            ['panel.financials.index', 'Financiero', true],
            ['panel.financials.index', 'Registrador', false],
            ['panel.financials.index', 'Medico', false],
            ['panel.financials.index', 'Secretaria', false],

            ['panel.doctor-schedules.index', 'Administrador', true],
            ['panel.doctor-schedules.index', 'Registrador', true],
            ['panel.doctor-schedules.index', 'Medico', true],
            ['panel.doctor-schedules.index', 'Financiero', false],
            ['panel.doctor-schedules.index', 'Secretaria', true],

            ['panel.doctor-schedules.create', 'Administrador', true],
            ['panel.doctor-schedules.create', 'Registrador', false],
            ['panel.doctor-schedules.create', 'Medico', false],
            ['panel.doctor-schedules.create', 'Financiero', false],
            ['panel.doctor-schedules.create', 'Secretaria', false],
        ];
    }

    #[DataProvider('routeRoleProvider')]
    public function test_route_access_per_role(string $routeName, string $role, bool $shouldAllow): void
    {
        $this->loginAs($role);

        $response = $this->get(route($routeName));

        if ($shouldAllow) {
            $response->assertOk();
        } else {
            $response->assertForbidden();
        }
    }
}
