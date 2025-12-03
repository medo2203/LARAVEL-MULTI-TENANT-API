<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\UserSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property string $username
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string $password
 * @property Role $role
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'username',
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /**
     * Get the tenant that owns the user.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the user's settings.
     */
    public function settings(): HasOne
    {
        return $this->hasOne(UserSettings::class);
    }

    /**
     * Get the user's refresh tokens.
     */
    public function refreshTokens()
    {
        return $this->hasMany(\App\Models\RefreshToken::class);
    }

    /**
     * Get active refresh tokens only.
     */
    public function activeRefreshTokens()
    {
        return $this->refreshTokens()->valid();
    }

    /**
     * Check if user is super admin (no tenant association)
     */
    public function isSuperAdmin(): bool
    {
        return $this->tenant_id === null && $this->role === Role::ADMIN;
    }

    /**
     * Check if user has admin privileges
     */
    public function isAdmin(): bool
    {
        return $this->role === Role::ADMIN;
    }

    /**
     * Check if user is a manager
     */
    public function isManager(): bool
    {
        return $this->role === Role::MANAGER;
    }

    /**
     * Check if user is an assistant
     */
    public function isAssistant(): bool
    {
        return $this->role === Role::ASSISTANT;
    }

    /**
     * Check if user has elevated privileges (admin or manager)
     */
    public function hasElevatedPrivileges(): bool
    {
        return in_array($this->role, [Role::ADMIN, Role::MANAGER]);
    }

    /**
     * Check if user can manage other users within their tenant
     */
    public function canManageUsers(): bool
    {
        return $this->isAdmin() || $this->isManager();
    }

    /**
     * Check if user belongs to a specific tenant
     */
    public function belongsToTenant(int $tenantId): bool
    {
        return $this->tenant_id === $tenantId;
    }

    /**
     * Get all assistants managed by this user (if manager)
     */
    public function managedAssistants()
    {
        if (!$this->isManager()) {
            return collect();
        }

        return static::where('tenant_id', $this->tenant_id)
            ->where('role', Role::ASSISTANT)
            ->get();
    }

    /**
     * Get the manager of this assistant
     */
    public function manager()
    {
        if (!$this->isAssistant() || !$this->tenant_id) {
            return null;
        }

        return static::where('tenant_id', $this->tenant_id)
            ->where('role', Role::MANAGER)
            ->first();
    }

    /**
     * Get user's full name
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Get or create user settings
     */
    public function getOrCreateSettings(): UserSettings
    {
        return $this->settings ?? $this->settings()->create([
            'language' => \App\Enums\Language::ENGLISH,
            'currency' => \App\Enums\Currency::USD,
        ]);
    }
}
