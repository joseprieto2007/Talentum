<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'nit',
    'legal_name',
    'address',
    'city',
    'email',
    'phone',
    'created_by',
])]
class Company extends Model
{
    use SoftDeletes;

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function productiveStages(): HasMany
    {
        return $this->hasMany(ProductiveStage::class, 'company_id');
    }
}
