<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consultation extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'attention_id',
        'reason',
        'anamnesis',
        'physical_exam',
        'diagnosis',
        'treatment',
        'indications',
        'observations',
    ];

    public function attention(): BelongsTo
    {
        return $this->belongsTo(Attention::class);
    }
}
