<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'linked_by',
    'provider',
    'institutional_email',
    'tenant_id',
    'drive_id',
    'root_item_id',
    'connection_status',
    'linked_at',
    'last_verified_at',
])]
#[Hidden([
    'credential_reference',
])]
class CloudAccount extends Model
{
    public $incrementing = false;

    protected $attributes = [
        'id' => 1,
    ];

    protected function casts(): array
    {
        return [
            'linked_at' => 'datetime',
            'last_verified_at' => 'datetime',
        ];
    }

    public function linkedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }
}
