<?php

namespace App\Models;

use App\Enums\ServiceCategory;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'category',
        'description',
        'estimated_duration_minutes',
        'price',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'category' => ServiceCategory::class,
            'price' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function insurancePrices(): HasMany
    {
        return $this->hasMany(ServiceInsurancePrice::class);
    }

    public function priceFor(?int $insuranceId): float
    {
        if ($insuranceId === null) {
            return (float) $this->price;
        }

        $override = $this->insurancePrices()->where('insurance_id', $insuranceId)->value('price');

        return $override !== null ? (float) $override : (float) $this->price;
    }
}
