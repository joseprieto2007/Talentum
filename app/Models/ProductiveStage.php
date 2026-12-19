<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'enrollment_id',
    'option_id',
    'company_id',
    'starts_on',
    'ends_on',
    'activated_at',
    'activated_by',
    'tutor_name',
    'tutor_email',
    'tutor_phone',
    'bitacoras_folder_item_id',
    'visitas_folder_item_id',
])]
class ProductiveStage extends Model
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'activated_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ProductiveStageOption::class, 'option_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function activatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class, 'productive_stage_id');
    }

    public function followUpVisits(): HasMany
    {
        return $this->hasMany(FollowUpVisit::class, 'productive_stage_id');
    }
}
