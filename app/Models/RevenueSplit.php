<?php

namespace App\Models;

use App\Enums\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueSplit extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_service_id',
        'doctor_id',
        'service_id',
        'category',
        'insurance_id',
        'price',
        'doctor_pct',
        'clinic_pct',
        'referral_pct',
        'doctor_amount',
        'clinic_amount',
        'referral_amount',
        'referral_name',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ServiceCategory::class,
            'price' => 'decimal:2',
            'doctor_pct' => 'decimal:2',
            'clinic_pct' => 'decimal:2',
            'referral_pct' => 'decimal:2',
            'doctor_amount' => 'decimal:2',
            'clinic_amount' => 'decimal:2',
            'referral_amount' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    public function appointmentService(): BelongsTo
    {
        return $this->belongsTo(AppointmentService::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function insurance(): BelongsTo
    {
        return $this->belongsTo(Insurance::class);
    }
}
