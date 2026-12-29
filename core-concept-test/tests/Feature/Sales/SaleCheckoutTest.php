<?php

namespace Tests\Feature\Sales;

use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Models\User;
use Database\Seeders\LocalPosIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SaleCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_checkout_page_is_available_inside_the_current_team(): void
    {
        $originalEnvironment = config('app.env');
        config(['app.env' => 'local']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');
        app(LocalPosIntegrationSeeder::class)->run();
        config(['app.env' => $originalEnvironment]);

        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $this->actingAs($operator)->get('/envax-pos-local-integration/pos')
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('sales/pos'));
    }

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

    public function test_sale_persists_multiple_cart_products_and_updates_each_stock_balance(): void
    {
        $originalEnvironment = config('app.env');
        config(['app.env' => 'local']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');
        app(LocalPosIntegrationSeeder::class)->run();
        config(['app.env' => $originalEnvironment]);

        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $firstProduct = EloquentProduct::where('sku', 'ENVAX-LOCAL-VASO-7OZ')->firstOrFail();
        $secondProduct = EloquentProduct::firstOrCreate(
            ['organization_id' => $operator->organization_id, 'site_id' => $operator->current_site_id, 'sku' => 'ENVAX-LOCAL-SERVILLETA'],
            ['name' => 'Servilleta local de prueba (FICTICIA)', 'uom' => 'UN', 'is_active' => true],
        );
        $secondBalance = EloquentStockBalance::firstOrCreate(
            ['organization_id' => $operator->organization_id, 'site_id' => $operator->current_site_id, 'product_id' => $secondProduct->id, 'location' => 'DEFAULT', 'lot_serial' => null],
            ['quantity_on_hand' => 40, 'quantity_reserved' => 0, 'quantity_available' => 40, 'quantity_blocked' => 0, 'quantity_in_quarantine' => 0],
        );
        DB::table('product_price_tiers')->insertOrIgnore([
            'organization_id' => $operator->organization_id, 'site_id' => $operator->current_site_id, 'product_id' => $secondProduct->id,
            'minimum_quantity' => 1, 'unit_price' => 2900, 'currency' => 'COP', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $customerId = (int) DB::table('customers')->where('customer_number', 'ENVAX-LOCAL-001')->value('id');
        $session = EloquentCashSession::create([
            'organization_id' => $operator->organization_id, 'site_id' => $operator->current_site_id,
            'user_id' => $operator->id, 'status' => 'open', 'opening_amount' => 50000, 'expected_amount' => 50000,
            'opened_at' => now(), 'idempotency_key' => 'test-open-multi-product-sale',
            'idempotency_fingerprint' => hash('sha256', 'test-open-multi-product-sale'),
        ]);

        $response = $this->actingAs($operator)->postJson('/api/v1/sales', [
            'cash_session_id' => $session->id, 'customer_id' => $customerId, 'currency' => 'COP',
            'lines' => [['product_id' => $firstProduct->id, 'quantity' => 2], ['product_id' => $secondProduct->id, 'quantity' => 3]],
            'payments' => [['method' => 'cash', 'amount' => 17700]],
        ], ['Idempotency-Key' => 'pos-sale-multiple-cart-lines']);

        $response->assertCreated()->assertJson(['total_amount' => 17700, 'status' => 'completed']);
        $saleId = (int) $response->json('sale_id');
        $this->assertDatabaseCount('sale_lines', 2);
        $this->assertDatabaseHas('sale_lines', ['sale_id' => $saleId, 'product_id' => $firstProduct->id, 'quantity' => 2]);
        $this->assertDatabaseHas('sale_lines', ['sale_id' => $saleId, 'product_id' => $secondProduct->id, 'quantity' => 3]);
        $this->assertDatabaseHas('stock_balances', ['product_id' => $firstProduct->id, 'quantity_on_hand' => 23]);
        $this->assertDatabaseHas('stock_balances', ['id' => $secondBalance->id, 'quantity_on_hand' => 37]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_amount' => 67700]);
        $this->actingAs($operator)->getJson("/api/v1/sales/{$saleId}/receipt")
            ->assertOk()->assertJsonCount(2, 'receipt.lines')->assertJsonPath('receipt.total_amount', 17700);
    }

    public function test_sale_applies_pricing_tax_and_receipt_keeps_the_tax_snapshot(): void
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
            'expected_amount' => 50000, 'opened_at' => now(), 'idempotency_key' => 'test-open-tax-sale-1',
            'idempotency_fingerprint' => hash('sha256', 'test-open-tax-sale-1'),
        ]);
        DB::table('product_tax_rules')->insert([
            'organization_id' => $operator->organization_id, 'site_id' => $operator->current_site_id,
            'product_id' => $product->id, 'tax_code' => 'VAT-TEST', 'tax_rate_percent' => 19,
            'tax_included' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($operator)->postJson('/api/v1/sales', [
            'cash_session_id' => $session->id, 'customer_id' => $customerId, 'currency' => 'COP',
            'lines' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [['method' => 'cash', 'amount' => 10710]],
        ], ['Idempotency-Key' => 'pos-sale-tax-001']);

        $response->assertCreated()->assertJson([
            'subtotal_amount' => 9000, 'tax_total' => 1710, 'total_amount' => 10710,
        ]);
        $saleId = (int) $response->json('sale_id');
        $this->assertDatabaseHas('sales', ['id' => $saleId, 'subtotal_amount' => 9000, 'tax_total' => 1710, 'total_amount' => 10710]);
        $this->assertDatabaseHas('sale_lines', [
            'sale_id' => $saleId, 'tax_code' => 'VAT-TEST', 'tax_rate_percent' => 19,
            'tax_included' => false, 'taxable_amount' => 9000, 'tax_amount' => 1710, 'line_total' => 10710,
        ]);
        $this->assertDatabaseHas('cash_movements', ['reference_type' => 'sale', 'amount' => 10710]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $session->id, 'expected_amount' => 60710]);

        $this->actingAs($operator)->getJson("/api/v1/sales/{$saleId}/receipt")
            ->assertOk()->assertJsonPath('receipt.lines.0.tax_code', 'VAT-TEST')
            ->assertJsonPath('receipt.lines.0.tax_amount', 1710)
            ->assertJsonPath('receipt.total_amount', 10710);
    }
}
