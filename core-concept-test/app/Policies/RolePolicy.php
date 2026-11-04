<?php

namespace App\Policies;

use App\Domains\Core\Infrastructure\EloquentRole;
use App\Models\User;

/**
 * Policy de rol. Autorización por operación.
 *
 * Un usuario solo puede gestionar roles de su propia organización.
 */
class RolePolicy
{
    public function view(User $user, EloquentRole $role): bool
    {
        return $user->canAccessOrganization((int) $role->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('roles.create');
    }

    public function update(User $user, EloquentRole $role): bool
    {
        return $user->canAccessOrganization((int) $role->organization_id)
            && $user->hasPermission('roles.update');
    }

    public function delete(User $user, EloquentRole $role): bool
    {
        return $user->canAccessOrganization((int) $role->organization_id)
            && $user->hasPermission('roles.delete');
    }
}
