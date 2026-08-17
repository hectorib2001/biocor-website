<?php

namespace App\Models;

use App\Enums\WorkStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attention extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'appointment_service_id',
        'patient_id',
        'doctor_id',
        'started_at',
        'finished_at',
        'status',
        'general_notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'status' => WorkStatus::class,
        ];
    }

    public function appointmentService(): BelongsTo
    {
        return $this->belongsTo(AppointmentService::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }

    public function study(): HasOne
    {
        return $this->hasOne(Study::class);
    }
}
