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
        'insurance_id',
        'status',
        'estimated_duration_minutes',
        'price',
        'paid',
        'coaseguro_amount',
        'coaseguro_paid',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => WorkStatus::class,
            'price' => 'decimal:2',
            'paid' => 'boolean',
            'coaseguro_amount' => 'decimal:2',
            'coaseguro_paid' => 'boolean',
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

    public function insurance(): BelongsTo
    {
        return $this->belongsTo(Insurance::class);
    }

    public function attention(): HasOne
    {
        return $this->hasOne(Attention::class);
    }

    public function revenueSplit(): HasOne
    {
        return $this->hasOne(RevenueSplit::class);
    }
}
