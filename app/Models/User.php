<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'first_names',
    'last_names',
    'document_type',
    'document_number',
    'email',
    'phone',
    'password',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'disabled_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function disabledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disabled_by')->withTrashed();
    }

    public function disabledUsers(): HasMany
    {
        return $this->hasMany(User::class, 'disabled_by');
    }

    public function instructorAssignments(): HasMany
    {
        return $this->hasMany(InstructorAssignment::class, 'instructor_id');
    }

    public function assignmentsMade(): HasMany
    {
        return $this->hasMany(InstructorAssignment::class, 'assigned_by');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'apprentice_id');
    }

    public function createdCompanies(): HasMany
    {
        return $this->hasMany(Company::class, 'created_by');
    }

    public function activatedStages(): HasMany
    {
        return $this->hasMany(ProductiveStage::class, 'activated_by');
    }

    public function linkedCloudAccount(): HasOne
    {
        return $this->hasOne(CloudAccount::class, 'linked_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    public function submittedLogbooks(): HasMany
    {
        return $this->hasMany(LogbookSubmission::class, 'submitted_by');
    }

    public function reviewsPerformed(): HasMany
    {
        return $this->hasMany(LogbookReview::class, 'reviewed_by');
    }

    public function recordedVisits(): HasMany
    {
        return $this->hasMany(FollowUpVisit::class, 'recorded_by');
    }

    public function imports(): HasMany
    {
        return $this->hasMany(Import::class, 'uploaded_by');
    }

    public function reviewNotifications(): HasMany
    {
        return $this->hasMany(ReviewNotification::class, 'recipient_id');
    }
}
