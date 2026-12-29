<?php

namespace Tests\Feature\Purchases;

use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Models\User;
use Database\Seeders\LocalPosIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PurchaseReceivingTest extends TestCase
{
    use RefreshDatabase;

    public function test_receiving_a_fictitious_supplier_purchase_updates_stock_and_is_auditable_and_idempotent(): void
    {
        config(['app.env' => 'local']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');
        app(LocalPosIntegrationSeeder::class)->run();

        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $permissionIds = collect([
            ['name' => 'Crear compras de prueba', 'slug' => 'purchases.create', 'action' => 'create', 'module' => 'purchases'],
            ['name' => 'Recibir compras de prueba', 'slug' => 'purchases.receive', 'action' => 'receive', 'module' => 'purchases'],
        ])->map(fn (array $permission): int => (int) EloquentPermission::firstOrCreate(['slug' => $permission['slug']], $permission)->id);
        $operator->roles()->firstOrFail()->permissions()->syncWithoutDetaching($permissionIds);
        $product = EloquentProduct::where('sku', 'ENVAX-LOCAL-VASO-7OZ')->firstOrFail();

        $purchase = $this->actingAs($operator)->postJson('/api/v1/purchases', [
            'supplier' => ['supplier_number' => 'SUP-FICT-001', 'name' => 'Proveedor de prueba (FICTICIO)'],
            'currency' => 'COP',
            'lines' => [['product_id' => $product->id, 'quantity' => 12, 'unit_cost' => 1200]],
        ], ['Idempotency-Key' => 'purchase-test-001'])->assertCreated();

        $lineId = (int) DB::table('purchase_order_lines')->where('purchase_order_id', $purchase->json('purchase_id'))->value('id');
        $payload = ['lines' => [['purchase_order_line_id' => $lineId, 'quantity' => 12]]];
        $receipt = $this->actingAs($operator)->postJson('/api/v1/purchases/'.$purchase->json('purchase_id').'/receive', $payload, ['Idempotency-Key' => 'receipt-test-001'])->assertCreated();
        $replay = $this->actingAs($operator)->postJson('/api/v1/purchases/'.$purchase->json('purchase_id').'/receive', $payload, ['Idempotency-Key' => 'receipt-test-001'])->assertOk();

        $this->assertSame($receipt->json('receipt_id'), $replay->json('receipt_id'));
        $this->assertDatabaseHas('stock_balances', ['product_id' => $product->id, 'quantity_on_hand' => 37]);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'movement_type' => 'receipt', 'quantity' => 12, 'reference_type' => 'purchase_receipt']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'purchases.receipt.confirmed', 'subject_type' => 'purchase_receipt']);
        $this->assertDatabaseCount('purchase_receipts', 1);
        $this->assertDatabaseCount('stock_movements', 1);

        $this->actingAs($operator)->postJson('/api/v1/purchases/'.$purchase->json('purchase_id').'/receive', [
            'lines' => [['purchase_order_line_id' => $lineId, 'quantity' => 1]],
        ], ['Idempotency-Key' => 'receipt-test-overage'])->assertStatus(409);
        $this->assertDatabaseCount('purchase_receipts', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_balances', ['product_id' => $product->id, 'quantity_on_hand' => 37]);
    }
}
