<?php

namespace Tests\Feature\Core;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_accion_sin_permiso_devuelve_403_en_el_servidor(): void
    {
        $this->seedCoreData();

        $usuarioSinPermiso = User::where('email', 'sin-permiso@example.com')->first();
        $orgA = EloquentOrganization::where('slug', 'org-a')->first();

        $response = $this->actingAs($usuarioSinPermiso)
            ->get(route('core.organizations.show', $orgA));

        $response->assertStatus(403);
    }

    public function test_usuario_con_permiso_ve_su_propia_organizacion_200(): void
    {
        $this->seedCoreData();

        $usuarioConPermiso = User::where('email', 'con-permiso@example.com')->first();
        $orgA = EloquentOrganization::where('slug', 'org-a')->first();

        $response = $this->actingAs($usuarioConPermiso)
            ->get(route('core.organizations.show', $orgA));

        $response->assertStatus(200);
    }

    protected function seedCoreData(): void
    {
        $orgA = EloquentOrganization::create([
            'name' => 'Organización A',
            'slug' => 'org-a',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $viewPermission = EloquentPermission::create([
            'name' => 'Ver organizaciones',
            'slug' => 'organizations.view',
            'module' => 'core',
            'action' => 'view',
        ]);

        $roleA = EloquentRole::create([
            'organization_id' => $orgA->id,
            'name' => 'Usuario con permiso',
            'slug' => 'usuario-con-permiso',
            'description' => 'Rol con permiso de ver organizaciones',
        ]);
        $roleA->permissions()->attach($viewPermission);

        User::factory()->create([
            'name' => 'Usuario con permiso',
            'email' => 'con-permiso@example.com',
            'organization_id' => $orgA->id,
        ])->roles()->attach($roleA);

        User::factory()->create([
            'name' => 'Usuario sin permiso',
            'email' => 'sin-permiso@example.com',
            'organization_id' => $orgA->id,
        ]);
    }
}
