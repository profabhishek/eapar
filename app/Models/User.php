<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\SetPasswordNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'employee_code', 'name', 'email', 'mobile', 'designation_id', 'office_id',
        'default_reporting_officer_id', 'default_reviewing_officer_id', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_active' => 'boolean',
            'password' => 'hashed',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)),
        );
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function defaultReportingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_reporting_officer_id');
    }

    public function defaultReviewingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_reviewing_officer_id');
    }

    public function apars(): HasMany
    {
        return $this->hasMany(Apar::class, 'employee_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    /** Administration Section rights (Super Admin has them too). */
    public function isAdmin(): bool
    {
        return $this->role === Role::Admin || $this->role === Role::SuperAdmin;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** "Name – Designation, Office" for dropdowns and lists. */
    public function displayName(): string
    {
        $parts = [$this->name];
        if ($this->designation) {
            $parts[] = $this->designation->name;
        }
        $label = implode(' – ', $parts);

        return $this->office ? $label.', '.$this->office->name : $label;
    }

    /** Password reset notification is used as the "set your password" invite / reset mail. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new SetPasswordNotification($token));
    }
}
