<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Domains\Warehouse\Infrastructure\EloquentStockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterStockMovementTest extends TestCase
{
    use RefreshDatabase;

    private array $org = ['organization_id' => 1, 'site_id' => 1];

    protected function setUp(): void
    {
        parent::setUp();

        // Crear producto de prueba
        EloquentProduct::create(array_merge($this->org, [
            'sku' => 'PROD-001',
            'name' => 'Producto de prueba',
            'uom' => 'UN',
            'is_active' => true,
        ]));
    }

    public function test_entrada_de_stock_registra_movimiento_y_aumenta_saldo(): void
    {
        $response = $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'movement_type' => 'receipt',
            'quantity' => 10,
            'operator_id' => 1,
            'to_location' => 'A-01',
            'evidence' => 'recepcion de prueba',
        ]);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        // Verificar que el movimiento se registró
        $this->assertDatabaseHas('stock_movements', [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'movement_type' => 'receipt',
            'quantity' => 10,
        ]);

        // Verificar que el saldo se actualizó
        $balance = EloquentStockBalance::where('organization_id', 1)
            ->where('site_id', 1)
            ->where('product_id', 1)
            ->where('location', 'A-01')
            ->first();

        $this->assertNotNull($balance);
        $this->assertEquals(10.0, (float) $balance->quantity_on_hand);
        $this->assertEquals(10.0, (float) ($balance->quantity_on_hand - $balance->quantity_reserved - $balance->quantity_blocked - $balance->quantity_in_quarantine));
    }

    public function test_salida_de_stock_disminuye_saldo(): void
    {
        // Primero una entrada
        $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'movement_type' => 'receipt',
            'quantity' => 10,
            'operator_id' => 1,
            'to_location' => 'A-01',
        ]);

        // Ahora una salida
        $response = $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'movement_type' => 'issue',
            'quantity' => 4,
            'operator_id' => 1,
            'from_location' => 'A-01',
        ]);

        $response->assertStatus(201);

        $balance = EloquentStockBalance::where('organization_id', 1)
            ->where('site_id', 1)
            ->where('product_id', 1)
            ->where('location', 'A-01')
            ->first();

        $this->assertEquals(6.0, (float) $balance->quantity_on_hand);
        $this->assertEquals(6.0, (float) ($balance->quantity_on_hand - $balance->quantity_reserved - $balance->quantity_blocked - $balance->quantity_in_quarantine));
    }

    public function test_producto_inexistente_devuelve_404_no_500(): void
    {
        $response = $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 99999,
            'movement_type' => 'receipt',
            'quantity' => 5,
            'operator_id' => 1,
        ]);

        $response->assertStatus(404);
        $response->assertJson(['error' => 'product_not_found']);
    }

    public function test_stock_insuficiente_devuelve_409_no_500(): void
    {
        // Sin saldo previo, intentar salida
        $response = $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'movement_type' => 'issue',
            'quantity' => 5,
            'operator_id' => 1,
            'from_location' => 'A-01',
        ]);

        $response->assertStatus(409);
        $response->assertJson(['error' => 'insufficient_stock']);
    }

    public function test_cantidad_cero_devuelve_422_no_500(): void
    {
        $response = $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'movement_type' => 'receipt',
            'quantity' => 0,
            'operator_id' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'invalid_movement']);
    }

    public function test_campos_faltantes_devuelve_422(): void
    {
        $response = $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            // falta site_id, product_id, etc.
        ]);

        $response->assertStatus(422);
    }

    public function test_movimiento_registra_evidencia_y_confirmed_at(): void
    {
        $response = $this->postJson(route('api.warehouse.movements.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'movement_type' => 'receipt',
            'quantity' => 7,
            'operator_id' => 1,
            'to_location' => 'B-02',
            'evidence' => 'foto-recepcion-001.jpg',
        ]);

        $response->assertStatus(201);

        $movement = EloquentStockMovement::where('evidence', 'foto-recepcion-001.jpg')->first();
        $this->assertNotNull($movement);
        $this->assertNotNull($movement->confirmed_at);
    }
}
