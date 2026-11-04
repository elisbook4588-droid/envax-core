<?php

namespace App\Policies;

use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;

/**
 * Policy de sede. Autorización por operación, no por pantalla.
 *
 * Regla de aislamiento: un usuario solo puede operar sobre sitios de su propia
 * organización.
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 */
class SitePolicy
{
    public function view(User $user, EloquentSite $site): bool
    {
        return $user->canAccessOrganization((int) $site->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('sites.create');
    }

    public function update(User $user, EloquentSite $site): bool
    {
        return $user->canAccessOrganization((int) $site->organization_id)
            && $user->hasPermission('sites.update');
    }

    public function delete(User $user, EloquentSite $site): bool
    {
        return $user->canAccessOrganization((int) $site->organization_id)
            && $user->hasPermission('sites.delete');
    }
}
