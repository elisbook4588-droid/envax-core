<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarehouseContextSecurityTest extends TestCase
{
    use RefreshDatabase;

    private EloquentOrganization $organization;
    private EloquentSite $site;
    private EloquentProduct $product;
    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = EloquentOrganization::create([
            'name' => 'Organización A', 'slug' => 'org-a', 'currency' => 'USD', 'timezone' => 'America/Bogota',
        ]);
        $this->site = EloquentSite::create([
            'organization_id' => $this->organization->id, 'name' => 'Sede A', 'slug' => 'sede-a', 'timezone' => 'America/Bogota', 'is_active' => true,
        ]);

        $permission = EloquentPermission::create([
            'name' => 'Crear productos', 'slug' => 'warehouse.products.create', 'module' => 'warehouse', 'action' => 'create',
        ]);
        $role = EloquentRole::create([
            'organization_id' => $this->organization->id, 'name' => 'Warehouse', 'slug' => 'warehouse',
        ]);
        $role->permissions()->attach($permission);

        $this->operator = User::factory()->create([
            'organization_id' => $this->organization->id, 'current_site_id' => $this->site->id,
        ]);
        $this->operator->roles()->attach($role);
        DB::table('organization_user')->insert([
            'organization_id' => $this->organization->id, 'user_id' => $this->operator->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('site_user')->insert([
            'site_id' => $this->site->id, 'user_id' => $this->operator->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->product = EloquentProduct::create([
            'organization_id' => $this->organization->id, 'site_id' => $this->site->id,
            'sku' => 'SKU-001', 'name' => 'Producto', 'uom' => 'UN', 'is_active' => true,
        ]);
    }

    public function test_producto_no_autenticado_es_rechazado(): void
    {
        $this->getJson(route('api.warehouse.products.show', ['sku' => $this->product->sku]))
            ->assertUnauthorized();
    }

    public function test_movimiento_no_autenticado_es_rechazado(): void
    {
        $this->postJson(route('api.warehouse.movements.store'), [
            'product_id' => $this->product->id,
            'movement_type' => 'receipt',
            'quantity' => 1,
        ])->assertUnauthorized();
    }

    public function test_saldo_rechaza_usuario_sin_membresia_de_organizacion_y_sede(): void
    {
        $outsider = User::factory()->create([
            'organization_id' => $this->organization->id, 'current_site_id' => $this->site->id,
        ]);

        $this->actingAs($outsider)
            ->getJson(route('api.warehouse.products.balance', ['product' => $this->product->id]))
            ->assertForbidden();
    }

    public function test_lectura_rechaza_contexto_de_organizacion_y_sede_manipulado(): void
    {
        $this->actingAs($this->operator)
            ->getJson(route('api.warehouse.products.show', ['sku' => $this->product->sku]).'?organization_id=999&site_id=999')
            ->assertStatus(422);
    }

    public function test_creacion_rechaza_contexto_de_organizacion_y_sede_manipulado(): void
    {
        $this->actingAs($this->operator)
            ->postJson(route('api.warehouse.products.store'), [
                'organization_id' => 999,
                'site_id' => 999,
                'sku' => 'SKU-002',
                'name' => 'No debe crearse',
            ])
            ->assertStatus(422);

        $this->assertDatabaseMissing('products', ['sku' => 'SKU-002']);
    }

    public function test_movimiento_rechaza_contexto_de_organizacion_y_sede_manipulado(): void
    {
        $this->actingAs($this->operator)
            ->postJson(route('api.warehouse.movements.store'), [
                'organization_id' => 999,
                'site_id' => 999,
                'product_id' => $this->product->id,
                'movement_type' => 'receipt',
                'quantity' => 1,
            ])
            ->assertStatus(422);
    }

    public function test_producto_creado_usa_contexto_autenticado_y_no_payload(): void
    {
        $this->actingAs($this->operator)
            ->postJson(route('api.warehouse.products.store'), [
                'sku' => 'SKU-002', 'name' => 'Producto seguro',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-002',
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
        ]);
    }
}
