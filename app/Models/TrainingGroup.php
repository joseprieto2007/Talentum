<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'training_program_id',
    'group_number',
    'start_date',
    'end_date',
])]
class TrainingGroup extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class, 'training_program_id');
    }

    public function instructorAssignments(): HasMany
    {
        return $this->hasMany(InstructorAssignment::class, 'training_group_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'training_group_id');
    }

    public function imports(): HasMany
    {
        return $this->hasMany(Import::class, 'training_group_id');
    }
}
