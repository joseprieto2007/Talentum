<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'import_id',
    'sheet_name',
    'row_number',
    'status',
    'validation_errors',
    'processed_at',
])]
class ImportRow extends Model
{
    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'validation_errors' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class, 'import_id');
    }
}
