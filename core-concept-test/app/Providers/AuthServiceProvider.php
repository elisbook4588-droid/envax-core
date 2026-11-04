<?php

namespace App\Providers;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;
use App\Policies\OrganizationPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\SitePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * Registro de políticas de autorización por operación.
 *
 * Las políticas se vinculan a los modelos Eloquent del dominio Core.
 * El descubrimiento automático de Laravel no alcanza porque los modelos
 * viven bajo app/Domains/ (no app/Models), por lo que se registran aquí.
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        EloquentOrganization::class => OrganizationPolicy::class,
        EloquentSite::class => SitePolicy::class,
        EloquentRole::class => RolePolicy::class,
        EloquentPermission::class => PermissionPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Habilidad global: un usuario solo puede ver organizaciones propias.
        Gate::define('organizations.view-own', function (User $user) {
            return $user->organization_id !== null;
        });
    }
}
