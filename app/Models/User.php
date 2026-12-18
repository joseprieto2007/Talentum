<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $first_names
 * @property string $last_names
 * @property string $document_type
 * @property string $document_number
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $phone
 * @property string $password
 * @property string $administrative_status
 * @property Carbon|null $disabled_at
 * @property int|null $disabled_by
 * @property string|null $remember_token
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $name
 */
#[Fillable([
    'first_names',
    'last_names',
    'document_type',
    'document_number',
    'email',
    'phone',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'disabled_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's full name.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => trim(
                $this->first_names.' '.$this->last_names
            ),
        );
    }

    /**
     * Get the user's initials.
     */
    public function initials(): string
    {
        return Str::upper(
            Str::substr(trim($this->first_names), 0, 1).
            Str::substr(trim($this->last_names), 0, 1)
        );
    }

    /**
     * Get the user who disabled this account.
     */
    public function disabledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disabled_by');
    }

    /**
     * Get the accounts disabled by this user.
     */
    public function disabledUsers(): HasMany
    {
        return $this->hasMany(User::class, 'disabled_by');
    }
}
