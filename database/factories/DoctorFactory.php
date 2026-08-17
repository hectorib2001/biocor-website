<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'license_number' => fake()->unique()->numerify('MAT-####'),
            'paternal_last_name' => fake()->lastName(),
            'maternal_last_name' => fake()->lastName(),
            'first_names' => fake()->firstName(),
            'specialty' => 'Cardiología clínica',
            'mobile_phone' => fake()->numerify('7#######'),
            'email' => fake()->unique()->safeEmail(),
            'active' => true,
        ];
    }
}
