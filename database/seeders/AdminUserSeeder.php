<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@biocor.bo');
        $password = env('ADMIN_PASSWORD', 'password');

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrador Biocor',
                'password' => $password,
                'active' => true,
            ]
        );

        if (! $admin->hasRole('Administrador')) {
            $admin->assignRole('Administrador');
        }
    }
}
