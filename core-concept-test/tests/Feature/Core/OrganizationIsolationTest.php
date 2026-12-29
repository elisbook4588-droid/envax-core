<?php

namespace Tests\Feature\Core;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_de_org_a_puede_ver_su_propia_organizacion(): void
    {
        $this->seedCoreData();

        $usuarioA = User::where('email', 'usuario-a@example.com')->first();
        $orgA = EloquentOrganization::where('slug', 'org-a')->first();

        $response = $this->actingAs($usuarioA)
            ->get(route('core.organizations.show', $orgA));

        $response->assertStatus(200);
        $response->assertJsonFragment(['name' => 'Organización A']);
    }

    public function test_usuario_de_org_a_no_puede_ver_organizacion_b_aislamiento(): void
    {
        $this->seedCoreData();

        $usuarioA = User::where('email', 'usuario-a@example.com')->first();
        $orgB = EloquentOrganization::where('slug', 'org-b')->first();

        $response = $this->actingAs($usuarioA)
            ->get(route('core.organizations.show', $orgB));

        $response->assertStatus(403);
    }

    public function test_usuario_de_org_b_puede_ver_su_propia_organizacion(): void
    {
        $this->seedCoreData();

        $usuarioB = User::where('email', 'usuario-b@example.com')->first();
        $orgB = EloquentOrganization::where('slug', 'org-b')->first();

        $response = $this->actingAs($usuarioB)
            ->get(route('core.organizations.show', $orgB));

        $response->assertStatus(200);
        $response->assertJsonFragment(['name' => 'Organización B']);
    }

    public function test_usuario_de_org_b_no_puede_ver_organizacion_a_aislamiento(): void
    {
        $this->seedCoreData();

        $usuarioB = User::where('email', 'usuario-b@example.com')->first();
        $orgA = EloquentOrganization::where('slug', 'org-a')->first();

        $response = $this->actingAs($usuarioB)
            ->get(route('core.organizations.show', $orgA));

        $response->assertStatus(403);
    }

    protected function seedCoreData(): void
    {
        $orgA = EloquentOrganization::create([
            'name' => 'Organización A',
            'slug' => 'org-a',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $orgB = EloquentOrganization::create([
            'name' => 'Organización B',
            'slug' => 'org-b',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $viewPermission = EloquentPermission::create([
            'name' => 'Ver organizaciones',
            'slug' => 'organizations.view',
            'module' => 'core',
            'action' => 'view',
        ]);

        $role = EloquentRole::create([
            'organization_id' => $orgA->id,
            'name' => 'Usuario',
            'slug' => 'usuario',
            'description' => 'Rol de usuario estándar',
        ]);
        $role->permissions()->attach($viewPermission);

        $roleB = EloquentRole::create([
            'organization_id' => $orgB->id,
            'name' => 'Usuario B',
            'slug' => 'usuario-b',
            'description' => 'Rol de usuario de la org B',
        ]);
        $roleB->permissions()->attach($viewPermission);

        User::factory()->create([
            'name' => 'Usuario A',
            'email' => 'usuario-a@example.com',
            'organization_id' => $orgA->id,
        ])->roles()->attach($role);

        User::factory()->create([
            'name' => 'Usuario B',
            'email' => 'usuario-b@example.com',
            'organization_id' => $orgB->id,
        ])->roles()->attach($roleB);
    }
}
