<?php

namespace Database\Factories;

use App\Enums\WorkStatus;
use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'service_id' => Service::factory(),
            'insurance_id' => null,
            'status' => WorkStatus::Completed,
            'estimated_duration_minutes' => 30,
            'price' => fake()->randomFloat(2, 50, 500),
            'paid' => true,
            'notes' => null,
        ];
    }
}
