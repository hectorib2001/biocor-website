<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'medical_record_number' => 'HC-'.fake()->unique()->numerify('#####'),
            'paternal_last_name' => fake()->lastName(),
            'maternal_last_name' => fake()->lastName(),
            'first_names' => fake()->firstName(),
            'national_id' => fake()->unique()->numerify('########'),
            'mobile_phone' => fake()->numerify('7#######'),
            'email' => fake()->unique()->safeEmail(),
            'birth_date' => fake()->date(),
            'address' => fake()->address(),
            'active' => true,
        ];
    }
}
