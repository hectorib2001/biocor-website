<?php

namespace Database\Factories;

use App\Enums\ServiceCategory;
use App\Models\AppointmentService;
use App\Models\Doctor;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

class RevenueSplitFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->randomFloat(2, 50, 500);
        $doctorPct = 60;
        $clinicPct = 40;
        $referralPct = 0;

        $doctorAmount = round($price * $doctorPct / 100, 2);
        $clinicAmount = round($price * $clinicPct / 100, 2);
        $referralAmount = round($price - $doctorAmount - $clinicAmount, 2);

        return [
            'appointment_service_id' => AppointmentService::factory(),
            'doctor_id' => Doctor::factory(),
            'service_id' => Service::factory(),
            'category' => ServiceCategory::Consultation,
            'insurance_id' => null,
            'price' => $price,
            'doctor_pct' => $doctorPct,
            'clinic_pct' => $clinicPct,
            'referral_pct' => $referralPct,
            'doctor_amount' => $doctorAmount,
            'clinic_amount' => $clinicAmount,
            'referral_amount' => $referralAmount,
            'referral_name' => null,
            'completed_at' => now(),
        ];
    }

    public function study(): static
    {
        return $this->state(fn () => [
            'category' => ServiceCategory::Study,
            'service_id' => Service::factory()->state(['category' => ServiceCategory::Study]),
        ]);
    }

    public function completedAt(\DateTimeInterface $when): static
    {
        return $this->state(fn () => ['completed_at' => $when]);
    }
}
