<?php

namespace App\Models;

use App\Concerns\HasTeams;
use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $current_team_id
 * @property int|null $organization_id
 * @property int|null $current_site_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read EloquentOrganization|null $organization
 * @property-read EloquentSite|null $currentSite
 * @property-read Collection<int, EloquentRole> $roles
 * @property-read Collection<int, EloquentPermission> $permissions
 * @property-read Team|null $currentTeam
 * @property-read Collection<int, Team> $ownedTeams
 * @property-read Collection<int, Membership> $teamMemberships
 * @property-read Collection<int, Team> $teams
 */
#[Fillable(['name', 'email', 'password', 'current_team_id', 'organization_id', 'current_site_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasTeams, Notifiable;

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
            'organization_id' => 'integer',
            'current_site_id' => 'integer',
        ];
    }

    /**
     * Get the organization the user belongs to.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(EloquentOrganization::class, 'organization_id');
    }

    /**
     * Get the user's current site.
     */
    public function currentSite(): BelongsTo
    {
        return $this->belongsTo(EloquentSite::class, 'current_site_id');
    }

    /**
     * Get all of the roles the user has.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            EloquentRole::class,
            'role_user',
            'user_id',
            'role_id',
        )->withTimestamps();
    }

    /**
     * Get all permissions through the user's roles.
     *
     * @return Collection<int, EloquentPermission>
     */
    public function getPermissionsAttribute(): Collection
    {
        return $this->roles()->with('permissions')->get()
            ->flatMap(fn (EloquentRole $role) => $role->permissions)
            ->unique('id')
            ->values();
    }

    /**
     * Determine if the user has a given permission slug.
     */
    public function hasPermission(string $slug): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('slug', $slug))
            ->exists();
    }

    /**
     * Determine if the user belongs to the given organization.
     */
    public function belongsToOrganization(int $organizationId): bool
    {
        return $this->organization_id === $organizationId;
    }

    /**
     * Determine if the user can access data of the given organization (isolation rule).
     */
    public function canAccessOrganization(int $organizationId): bool
    {
        return $this->belongsToOrganization($organizationId);
    }
}
