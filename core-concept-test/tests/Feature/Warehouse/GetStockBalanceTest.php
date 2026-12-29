<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GetStockBalanceTest extends TestCase
{
    use RefreshDatabase;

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
        $this->operator = User::factory()->create([
            'organization_id' => $organization->id, 'current_site_id' => $site->id,
        ]);
        DB::table('organization_user')->insert(['organization_id' => $organization->id, 'user_id' => $this->operator->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('site_user')->insert(['site_id' => $site->id, 'user_id' => $this->operator->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->product = EloquentProduct::create([
            'organization_id' => $organization->id,
            'site_id' => $site->id,
            'sku' => 'PROD-001',
            'name' => 'Producto de prueba',
            'uom' => 'UN',
            'is_active' => true,
        ]);
    }

    public function test_consultar_saldo_de_producto_existente_devuelve_200(): void
    {
        $response = $this->actingAs($this->operator)->getJson(route('api.warehouse.products.balance', ['product' => $this->product->id]));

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
        $response = $this->actingAs($this->operator)->getJson(route('api.warehouse.products.balance', ['product' => 99999]));

        $response->assertStatus(404);
        $response->assertJson(['error' => 'product_not_found']);
    }

    public function test_saldo_disponible_resta_reservados_bloqueados_y_cuarentena(): void
    {
        EloquentStockBalance::create([
            'organization_id' => $this->product->organization_id,
            'site_id' => $this->product->site_id,
            'product_id' => $this->product->id,
            'location' => 'A-01',
            'quantity_on_hand' => 100,
            'quantity_reserved' => 20,
            'quantity_blocked' => 10,
            'quantity_in_quarantine' => 5,
        ]);

        $response = $this->actingAs($this->operator)->getJson(route('api.warehouse.products.balance', ['product' => $this->product->id]).'?location=A-01');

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
