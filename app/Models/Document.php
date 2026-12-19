<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'uploaded_by',
    'original_name',
    'mime_type',
    'size_bytes',
    'checksum',
    'private_storage_key',
    'drive_item_id',
    'sync_status',
    'synced_at',
    'last_sync_error',
])]
#[Hidden([
    'private_storage_key',
    'last_sync_error',
])]
class Document extends Model
{
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    public function uploadedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function submission(): HasOne
    {
        return $this->hasOne(LogbookSubmission::class, 'document_id');
    }

    public function visit(): HasOne
    {
        return $this->hasOne(FollowUpVisit::class, 'document_id');
    }
}
