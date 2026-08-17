<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Study extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'attention_id',
        'study_type',
        'indication',
        'result',
        'observations',
        'performed_at',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
        ];
    }

    public function attention(): BelongsTo
    {
        return $this->belongsTo(Attention::class);
    }
}
