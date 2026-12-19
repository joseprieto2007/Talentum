<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'logbook_id',
    'submitted_by',
    'document_id',
    'version_number',
    'submitted_at',
    'reported_starts_on',
    'reported_ends_on',
])]
class LogbookSubmission extends Model
{
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'submitted_at' => 'datetime',
            'reported_starts_on' => 'date',
            'reported_ends_on' => 'date',
        ];
    }

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class, 'logbook_id');
    }

    public function submittedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(LogbookReview::class, 'submission_id');
    }
}
