<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'primary_department_id',
        'active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    // --- Relationships ------------------------------------------------

    public function primaryDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'primary_department_id');
    }

    /** All departments this user is assigned to (spec §5.2). */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)->withTimestamps();
    }

    /** Departments where this user is the responsible supervisor. */
    public function supervisedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'supervisor_id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class)->latest();
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->whereNull('read_at')->count();
    }

    // --- Role helpers (bridge Spatie roles ↔ UserRole enum) ----------

    /**
     * The user's primary role as a typed enum, derived from the first
     * assigned Spatie role. Lets views do `$user->role?->label()`.
     */
    public function getRoleAttribute(): ?UserRole
    {
        $name = $this->roles->first()?->name;

        return $name ? UserRole::tryFrom($name) : null;
    }

    public function isMonitor(): bool
    {
        return $this->role === UserRole::Monitor;
    }

    /** Monitor accounts must never see confidential content (spec §5.11). */
    public function canSeeConfidential(): bool
    {
        return $this->role?->canSeeConfidential() ?? false;
    }
}
