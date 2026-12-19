<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'productive_stage_id',
    'number',
    'period_starts_on',
    'period_ends_on',
    'due_at',
])]
class Logbook extends Model
{
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'period_starts_on' => 'date',
            'period_ends_on' => 'date',
            'due_at' => 'datetime',
        ];
    }

    public function productiveStage(): BelongsTo
    {
        return $this->belongsTo(ProductiveStage::class, 'productive_stage_id');
    }

    public function logbookSubmissions(): HasMany
    {
        return $this->hasMany(LogbookSubmission::class, 'logbook_id');
    }
}
