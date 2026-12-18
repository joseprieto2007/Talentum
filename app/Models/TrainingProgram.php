<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code',
    'name',
    'training_level',
    'description',
])]
class TrainingProgram extends Model
{
    use SoftDeletes;

    public function trainingGroups(): HasMany
    {
        return $this->hasMany(TrainingGroup::class, 'training_program_id');
    }
}
