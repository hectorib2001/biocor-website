<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Doctor extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'license_number',
        'paternal_last_name',
        'maternal_last_name',
        'first_names',
        'specialty',
        'mobile_phone',
        'email',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function scheduleExceptions(): HasMany
    {
        return $this->hasMany(DoctorScheduleException::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function attentions(): HasMany
    {
        return $this->hasMany(Attention::class);
    }

    public function serviceRates(): HasMany
    {
        return $this->hasMany(DoctorServiceRate::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function fullName(): string
    {
        return trim("{$this->first_names} {$this->paternal_last_name} {$this->maternal_last_name}");
    }
}
