<?php

namespace Database\Factories;

use App\Enums\ServiceCategory;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorServiceRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'category' => ServiceCategory::Consultation,
            'service_id' => null,
            'doctor_pct' => 60,
            'clinic_pct' => 40,
            'referral_pct' => 0,
            'active' => true,
        ];
    }
}
