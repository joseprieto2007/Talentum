<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'productive_stage_id',
    'visit_type',
    'due_on',
    'scheduled_at',
    'carried_out_at',
    'recorded_by',
    'observations',
    'document_id',
])]
class FollowUpVisit extends Model
{
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'scheduled_at' => 'datetime',
            'carried_out_at' => 'datetime',
        ];
    }

    public function productiveStage(): BelongsTo
    {
        return $this->belongsTo(ProductiveStage::class, 'productive_stage_id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}
