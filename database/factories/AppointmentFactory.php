<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'scheduled_at' => now()->addDay()->setTime(9, 0),
            'estimated_duration_minutes' => 30,
            'status' => AppointmentStatus::Scheduled,
            'reason' => fake()->sentence(),
        ];
    }
}
