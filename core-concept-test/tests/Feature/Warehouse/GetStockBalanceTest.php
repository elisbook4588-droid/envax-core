<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetStockBalanceTest extends TestCase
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
    }

    public function test_consultar_saldo_de_producto_existente_devuelve_200(): void
    {
        $response = $this->getJson(route('api.warehouse.products.balance', ['product' => 1]).'?organization_id=1&site_id=1');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'balance' => [
                'product_id',
                'location',
                'quantity_on_hand',
                'quantity_reserved',
                'quantity_blocked',
                'quantity_in_quarantine',
                'available',
            ],
        ]);
    }

    public function test_consultar_saldo_producto_inexistente_devuelve_404(): void
    {
        $response = $this->getJson(route('api.warehouse.products.balance', ['product' => 99999]).'?organization_id=1&site_id=1');

        $response->assertStatus(404);
        $response->assertJson(['error' => 'product_not_found']);
    }

    public function test_saldo_disponible_resta_reservados_bloqueados_y_cuarentena(): void
    {
        EloquentStockBalance::create([
            'organization_id' => 1,
            'site_id' => 1,
            'product_id' => 1,
            'location' => 'A-01',
            'quantity_on_hand' => 100,
            'quantity_reserved' => 20,
            'quantity_blocked' => 10,
            'quantity_in_quarantine' => 5,
        ]);

        $response = $this->getJson(route('api.warehouse.products.balance', ['product' => 1]).'?organization_id=1&site_id=1&location=A-01');

        $response->assertStatus(200);
        $response->assertJson([
            'balance' => [
                'quantity_on_hand' => 100.0,
                'quantity_reserved' => 20.0,
                'quantity_blocked' => 10.0,
                'quantity_in_quarantine' => 5.0,
                'available' => 65.0,
            ],
        ]);
    }
}
