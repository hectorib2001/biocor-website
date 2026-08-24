<?php

namespace App\Models;

use App\Enums\ServiceCategory;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorServiceRate extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'doctor_id',
        'category',
        'service_id',
        'doctor_pct',
        'clinic_pct',
        'referral_pct',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'category' => ServiceCategory::class,
            'doctor_pct' => 'decimal:2',
            'clinic_pct' => 'decimal:2',
            'referral_pct' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
