<?php

namespace Database\Factories;

use App\Enums\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'category' => fake()->randomElement(ServiceCategory::cases()),
            'description' => fake()->sentence(),
            'estimated_duration_minutes' => 30,
            'price' => fake()->randomFloat(2, 50, 500),
            'active' => true,
        ];
    }
}
