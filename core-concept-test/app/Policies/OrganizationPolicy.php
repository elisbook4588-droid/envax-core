<?php

namespace App\Policies;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Models\User;

/**
 * Policy de organización. Autorización por operación, no por pantalla.
 *
 * Regla de aislamiento: un usuario solo puede operar sobre organizaciones
 * a las que pertenece (organization_id coincide).
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 * @see docs/patterns/05-ARCHITECTURAL-IMPLICATIONS.md §2.2
 */
class OrganizationPolicy
{
    /**
     * Determinar si el usuario puede ver la organización.
     */
    public function view(User $user, EloquentOrganization $organization): bool
    {
        return $user->canAccessOrganization((int) $organization->id)
            && $user->hasPermission('organizations.view');
    }

    /**
     * Determinar si el usuario puede crear organizaciones.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('organizations.create');
    }

    /**
     * Determinar si el usuario puede actualizar la organización.
     */
    public function update(User $user, EloquentOrganization $organization): bool
    {
        return $user->canAccessOrganization((int) $organization->id)
            && $user->hasPermission('organizations.update');
    }

    /**
     * Determinar si el usuario puede eliminar la organización.
     */
    public function delete(User $user, EloquentOrganization $organization): bool
    {
        return $user->canAccessOrganization((int) $organization->id)
            && $user->hasPermission('organizations.delete');
    }
}
