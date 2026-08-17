<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\Users\Form;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class UsersManagementTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_administrador_can_view_users_index(): void
    {
        $this->loginAs('Administrador');

        $this->get(route('panel.users.index'))->assertOk();
    }

    public function test_administrador_can_create_a_registrador_user(): void
    {
        $this->loginAs('Administrador');

        Livewire::test(Form::class, ['user' => null])
            ->set('name', 'Nueva Registradora')
            ->set('email', 'registradora@biocor.bo')
            ->set('password', 'password123')
            ->set('role', 'Registrador')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::where('email', 'registradora@biocor.bo')->firstOrFail();

        $this->assertTrue($user->hasRole('Registrador'));
    }

    public function test_non_administrador_roles_cannot_access_users_index(): void
    {
        foreach (['Registrador', 'Medico', 'Financiero'] as $role) {
            $this->loginAs($role);

            $this->get(route('panel.users.index'))->assertForbidden();
        }
    }
}
