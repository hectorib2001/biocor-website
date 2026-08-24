<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'created_by',
        'scheduled_at',
        'estimated_duration_minutes',
        'status',
        'confirmed_at',
        'reason',
        'notes',
        'referral_pct',
        'referral_name',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'referral_pct' => 'decimal:2',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function endsAt(): \Carbon\Carbon
    {
        return $this->scheduled_at->copy()->addMinutes($this->estimated_duration_minutes ?? 30);
    }
}
