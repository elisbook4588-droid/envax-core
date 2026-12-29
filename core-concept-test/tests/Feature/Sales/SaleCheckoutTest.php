<?php

namespace Tests\Feature\Sales;

use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Models\User;
use Database\Seeders\LocalPosIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_sale_is_idempotent_and_updates_sale_stock_cash_and_audit_together(): void
    {
        $originalEnvironment = config('app.env');
        config(['app.env' => 'local']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');
        app(LocalPosIntegrationSeeder::class)->run();
        config(['app.env' => $originalEnvironment]);

        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $product = EloquentProduct::where('sku', 'ENVAX-LOCAL-VASO-7OZ')->firstOrFail();
        $customerId = (int) DB::table('customers')->where('customer_number', 'ENVAX-LOCAL-001')->value('id');
        $session = EloquentCashSession::create([
            'organization_id' => $operator->organization_id, 'site_id' => $operator->current_site_id,
            'user_id' => $operator->id, 'status' => 'open', 'opening_amount' => 50000,
            'expected_amount' => 50000, 'opened_at' => now(), 'idempotency_key' => 'test-open-sale-1',
            'idempotency_fingerprint' => hash('sha256', 'test-open-sale-1'),
        ]);
        $payload = [
            'cash_session_id' => $session->id,
            'customer_id' => $customerId,
            'currency' => 'COP',
            'lines' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 1]],
            'payments' => [['method' => 'cash', 'amount' => 9000]],
        ];

        $first = $this->actingAs($operator)->postJson('/api/v1/sales', $payload, ['Idempotency-Key' => 'pos-sale-001']);
        $first->assertCreated()->assertJson(['success' => true, 'total_amount' => 9000, 'status' => 'completed']);
        $second = $this->actingAs($operator)->postJson('/api/v1/sales', $payload, ['Idempotency-Key' => 'pos-sale-001']);
        $second->assertOk()->assertJson(['sale_id' => $first->json('sale_id')]);

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_lines', 1);
        $this->assertDatabaseCount('sale_payments', 1);
        $this->assertDatabaseHas('sale_lines', ['sale_id' => $first->json('sale_id'), 'unit_price' => 4500]);
        $this->assertDatabaseHas('sale_lines', ['sale_id' => $first->json('sale_id'), 'price_tier_id' => DB::table('product_price_tiers')->where('product_id', $product->id)->value('id')]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('cash_movements', 1);
        $this->assertDatabaseHas('stock_balances', ['product_id' => $product->id, 'quantity_on_hand' => 23]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_amount' => 59000]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sales.sale.completed', 'subject_type' => 'sale']);

        $oversell = $payload;
        $oversell['lines'][0]['quantity'] = 30;
        $oversell['payments'][0]['amount'] = 135000;
        $this->actingAs($operator)->postJson('/api/v1/sales', $oversell, ['Idempotency-Key' => 'pos-sale-oversell'])
            ->assertStatus(409)->assertJson(['error' => 'insufficient_stock']);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('cash_movements', 1);
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_amount' => 59000]);
    }
}
