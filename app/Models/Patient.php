<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'medical_record_number',
        'paternal_last_name',
        'maternal_last_name',
        'first_names',
        'national_id',
        'mobile_phone',
        'email',
        'birth_date',
        'address',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'active' => 'boolean',
        ];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function fullName(): string
    {
        return trim("{$this->first_names} {$this->paternal_last_name} {$this->maternal_last_name}");
    }
}
