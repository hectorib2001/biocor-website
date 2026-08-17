<?php

namespace App\Models;

use App\Enums\WorkStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AppointmentService extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'appointment_id',
        'service_id',
        'status',
        'estimated_duration_minutes',
        'price',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => WorkStatus::class,
            'price' => 'decimal:2',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function attention(): HasOne
    {
        return $this->hasOne(Attention::class);
    }
}
