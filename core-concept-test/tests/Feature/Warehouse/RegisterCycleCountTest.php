<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Warehouse\Infrastructure\EloquentCycleCount;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterCycleCountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        EloquentProduct::create([
            'organization_id' => 1,
            'site_id' => 1,
            'sku' => 'PROD-001',
            'name' => 'Producto de prueba',
            'uom' => 'UN',
            'is_active' => true,
        ]);

        // Saldo previo en sistema
        EloquentStockBalance::create([
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'location' => 'A-01',
            'quantity_on_hand' => 100,
            'quantity_reserved' => 0,
            'quantity_blocked' => 0,
            'quantity_in_quarantine' => 0,
        ]);
    }

    public function test_conteo_registra_diferencia_sin_tocar_stock_balances(): void
    {
        $saldoAntes = EloquentStockBalance::where('organization_id', 1)
            ->where('site_id', 1)
            ->where('product_id', 1)
            ->where('location', 'A-01')
            ->value('quantity_on_hand');

        $this->assertEquals(100.0, (float) $saldoAntes);

        $response = $this->postJson(route('api.warehouse.counts.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'created_by' => 1,
            'lines' => [
                [
                    'product_id' => 1,
                    'location' => 'A-01',
                    'system_quantity' => 100,
                    'counted_quantity' => 95,
                    'evidence' => 'conteo-fisico-001.jpg',
                ],
            ],
        ]);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        // El conteo se registró en estado pending_review
        $this->assertDatabaseHas('cycle_counts', [
            'organization_id' => 1,
            'site_id' => 1,
            'status' => 'pending_review',
        ]);

        // La línea de conteo registra la diferencia (evidencia)
        $this->assertDatabaseHas('cycle_count_lines', [
            'cycle_count_id' => EloquentCycleCount::first()->id,
            'product_id' => 1,
            'location' => 'A-01',
            'system_quantity' => 100,
            'counted_quantity' => 95,
            'difference' => -5,
        ]);

        // REGLA C-06: el stock_balances NO debe haberse tocado por el conteo
        $saldoDespues = EloquentStockBalance::where('organization_id', 1)
            ->where('site_id', 1)
            ->where('product_id', 1)
            ->where('location', 'A-01')
            ->value('quantity_on_hand');

        $this->assertEquals(100.0, (float) $saldoDespues, 'El conteo cíclico no debe ajustar el saldo automáticamente.');
    }

    public function test_conteo_sin_lineas_devuelve_422(): void
    {
        $response = $this->postJson(route('api.warehouse.counts.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'created_by' => 1,
            'lines' => [],
        ]);

        $response->assertStatus(422);
    }

    public function test_listar_conteos_pendientes(): void
    {
        $this->postJson(route('api.warehouse.counts.store'), [
            'organization_id' => 1,
            'site_id' => 1,
            'created_by' => 1,
            'lines' => [
                [
                    'product_id' => 1,
                    'location' => 'A-01',
                    'system_quantity' => 10,
                    'counted_quantity' => 10,
                ],
            ],
        ]);

        $response = $this->getJson(route('api.warehouse.counts.pending').'?organization_id=1&site_id=1');

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'counts']);
        $this->assertCount(1, $response->json('counts'));
    }
}
