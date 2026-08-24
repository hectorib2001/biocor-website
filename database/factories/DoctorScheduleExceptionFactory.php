<?php

namespace Database\Factories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorScheduleExceptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'date' => now()->addDays(fake()->numberBetween(1, 30))->toDateString(),
            'is_day_off' => false,
            'start_time' => '09:00',
            'end_time' => '13:00',
            'notes' => null,
        ];
    }

    public function dayOff(): static
    {
        return $this->state(fn () => [
            'is_day_off' => true,
            'start_time' => null,
            'end_time' => null,
        ]);
    }
}
