<?php

namespace App\Policies;

use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Models\User;

/**
 * Policy de permiso. Los permisos son globales (no pertenecen a una organización),
 * pero su gestión requiere el permiso correspondiente.
 */
class PermissionPolicy
{
    public function view(User $user): bool
    {
        return $user->hasPermission('permissions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('permissions.create');
    }

    public function update(User $user, EloquentPermission $permission): bool
    {
        return $user->hasPermission('permissions.update');
    }

    public function delete(User $user, EloquentPermission $permission): bool
    {
        return $user->hasPermission('permissions.delete');
    }
}
