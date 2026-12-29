<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Domains\Warehouse\Infrastructure\EloquentStockMovement;
use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegisterStockMovementTest extends TestCase
{
    use RefreshDatabase;

    private array $org = [];
    private User $operator;
    private EloquentProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        $organization = EloquentOrganization::create([
            'name' => 'Organización de prueba', 'slug' => 'org-prueba', 'currency' => 'USD', 'timezone' => 'America/Bogota',
        ]);
        $site = EloquentSite::create([
            'organization_id' => $organization->id, 'name' => 'Sede', 'slug' => 'sede', 'timezone' => 'America/Bogota', 'is_active' => true,
        ]);
        $this->org = ['organization_id' => $organization->id, 'site_id' => $site->id];
        $this->operator = User::factory()->create([
            'organization_id' => $organization->id, 'current_site_id' => $site->id,
        ]);
        DB::table('organization_user')->insert(['organization_id' => $organization->id, 'user_id' => $this->operator->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('site_user')->insert(['site_id' => $site->id, 'user_id' => $this->operator->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->product = EloquentProduct::create(array_merge($this->org, [
            'sku' => 'PROD-001',
            'name' => 'Producto de prueba',
            'uom' => 'UN',
            'is_active' => true,
        ]));
    }

    public function test_entrada_de_stock_registra_movimiento_y_aumenta_saldo(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            'product_id' => $this->product->id,
            'movement_type' => 'receipt',
            'quantity' => 10,
            'to_location' => 'A-01',
            'evidence' => 'recepcion de prueba',
        ]);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        // Verificar que el movimiento se registró
        $this->assertDatabaseHas('stock_movements', [
            'organization_id' => $this->org['organization_id'],
            'site_id' => $this->org['site_id'],
            'product_id' => $this->product->id,
            'movement_type' => 'receipt',
            'quantity' => 10,
        ]);

        // Verificar que el saldo se actualizó
        $balance = EloquentStockBalance::where('organization_id', $this->org['organization_id'])
            ->where('site_id', $this->org['site_id'])
            ->where('product_id', $this->product->id)
            ->where('location', 'A-01')
            ->first();

        $this->assertNotNull($balance);
        $this->assertEquals(10.0, (float) $balance->quantity_on_hand);
        $this->assertEquals(10.0, (float) ($balance->quantity_on_hand - $balance->quantity_reserved - $balance->quantity_blocked - $balance->quantity_in_quarantine));
    }

    public function test_salida_de_stock_disminuye_saldo(): void
    {
        // Primero una entrada
        $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            'product_id' => $this->product->id,
            'movement_type' => 'receipt',
            'quantity' => 10,
            'to_location' => 'A-01',
        ]);

        // Ahora una salida
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            'product_id' => $this->product->id,
            'movement_type' => 'issue',
            'quantity' => 4,
            'from_location' => 'A-01',
        ]);
        $response->assertStatus(201);

        $balance = EloquentStockBalance::where('organization_id', $this->org['organization_id'])
            ->where('site_id', $this->org['site_id'])
            ->where('product_id', $this->product->id)
            ->where('location', 'A-01')
            ->first();

        $this->assertEquals(6.0, (float) $balance->quantity_on_hand);
        $this->assertEquals(6.0, (float) ($balance->quantity_on_hand - $balance->quantity_reserved - $balance->quantity_blocked - $balance->quantity_in_quarantine));
    }

    public function test_producto_inexistente_devuelve_404_no_500(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            'product_id' => 99999,
            'movement_type' => 'receipt',
            'quantity' => 5,
        ]);

        $response->assertStatus(404);
        $response->assertJson(['error' => 'product_not_found']);
    }

    public function test_stock_insuficiente_devuelve_409_no_500(): void
    {
        // Sin saldo previo, intentar salida
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            'product_id' => $this->product->id,
            'movement_type' => 'issue',
            'quantity' => 5,
            'from_location' => 'A-01',
        ]);

        $response->assertStatus(409);
        $response->assertJson(['error' => 'insufficient_stock']);
    }

    public function test_cantidad_cero_devuelve_422_no_500(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            'product_id' => $this->product->id,
            'movement_type' => 'receipt',
            'quantity' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'invalid_movement']);
    }

    public function test_campos_faltantes_devuelve_422(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            // faltan product_id y los demás campos
        ]);

        $response->assertStatus(422);
    }

    public function test_movimiento_registra_evidencia_y_confirmed_at(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.movements.store'), [
            'product_id' => $this->product->id,
            'movement_type' => 'receipt',
            'quantity' => 7,
            'to_location' => 'B-02',
            'evidence' => 'foto-recepcion-001.jpg',
        ]);

        $response->assertStatus(201);

        $movement = EloquentStockMovement::where('evidence', 'foto-recepcion-001.jpg')->first();
        $this->assertNotNull($movement);
        $this->assertNotNull($movement->confirmed_at);
    }
}
