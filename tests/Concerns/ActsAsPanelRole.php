<?php

namespace Tests\Concerns;

use App\Models\Doctor;
use App\Models\User;
use Database\Seeders\RoleSeeder;

trait ActsAsPanelRole
{
    protected function loginAs(string $role, array $attributes = []): User
    {
        $this->seed(RoleSeeder::class);

        if ($role === 'Medico' && ! isset($attributes['doctor_id'])) {
            $attributes['doctor_id'] = Doctor::factory()->create()->id;
        }

        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        $this->actingAs($user);

        return $user;
    }
}
