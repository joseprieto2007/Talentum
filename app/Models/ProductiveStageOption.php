<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'requires_company',
    'is_active',
])]
class ProductiveStageOption extends Model
{
    protected function casts(): array
    {
        return [
            'requires_company' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function productiveStages(): HasMany
    {
        return $this->hasMany(ProductiveStage::class, 'option_id');
    }
}
