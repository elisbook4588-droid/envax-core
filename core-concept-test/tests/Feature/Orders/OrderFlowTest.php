<?php

namespace Tests\Feature\Orders;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private EloquentOrganization $organization;
    private EloquentSite $site;
    private EloquentProduct $product;
    private User $operator;
    private int $customerId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organization = EloquentOrganization::create(['name' => 'Org Orders', 'slug' => 'org-orders', 'currency' => 'USD', 'timezone' => 'America/Bogota']);
        $this->site = EloquentSite::create(['organization_id' => $this->organization->id, 'name' => 'Sede Orders', 'slug' => 'sede-orders', 'timezone' => 'America/Bogota', 'is_active' => true]);
        $permissions = collect([
            ['name' => 'Crear pedidos', 'slug' => 'orders.create', 'action' => 'create'],
            ['name' => 'Confirmar pedidos', 'slug' => 'orders.confirm', 'action' => 'confirm'],
            ['name' => 'Liberar pedidos', 'slug' => 'orders.release', 'action' => 'release'],
            ['name' => 'Despachar pedidos', 'slug' => 'orders.fulfill', 'action' => 'fulfill'],
            ['name' => 'Registrar resultado de pago', 'slug' => 'orders.payment', 'action' => 'payment'],
        ])->map(fn (array $permission) => EloquentPermission::create($permission + ['module' => 'orders']))->all();
        $role = EloquentRole::create(['organization_id' => $this->organization->id, 'name' => 'Orders', 'slug' => 'orders']);
        $role->permissions()->attach(collect($permissions)->map(fn ($permission) => $permission->id)->all());
        $this->operator = User::factory()->create(['organization_id' => $this->organization->id, 'current_site_id' => $this->site->id]);
        $this->operator->roles()->attach($role);
        DB::table('organization_user')->insert(['organization_id' => $this->organization->id, 'user_id' => $this->operator->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('site_user')->insert(['site_id' => $this->site->id, 'user_id' => $this->operator->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->customerId = (int) DB::table('customers')->insertGetId(['organization_id' => $this->organization->id, 'customer_number' => 'CUS-001', 'name' => 'Cliente', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->product = EloquentProduct::create(['organization_id' => $this->organization->id, 'site_id' => $this->site->id, 'sku' => 'SKU-ORDER', 'name' => 'Producto pedido', 'uom' => 'UN', 'is_active' => true]);
        DB::table('product_price_tiers')->insert(['organization_id' => $this->organization->id, 'site_id' => $this->site->id, 'product_id' => $this->product->id, 'minimum_quantity' => 1, 'unit_price' => 10, 'currency' => 'USD', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_captura_pedido_toma_snapshot_del_producto_y_no_confia_en_el_cliente(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.orders.store'), [
            'customer_id' => $this->customerId,
            'lines' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 0.01]],
        ], ['Idempotency-Key' => 'order-001']);
        $response->assertCreated()->assertJson(['status' => 'draft']);
        $this->assertDatabaseHas('order_lines', ['product_id' => $this->product->id, 'product_sku_snapshot' => 'SKU-ORDER', 'quantity_ordered' => 2, 'quantity_remaining' => 2]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'orders.order.captured', 'subject_type' => 'order']);
        $this->assertDatabaseHas('orders', ['id' => $response->json('order_id'), 'total_amount' => 20]);
        $this->assertDatabaseHas('order_lines', ['product_id' => $this->product->id, 'unit_price' => 10, 'price_tier_id' => DB::table('product_price_tiers')->where('product_id', $this->product->id)->value('id')]);
    }

    public function test_browser_session_authenticates_against_api_after_real_login(): void
    {
        $this->post(route('login.store'), [
            'email' => $this->operator->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->postJson(route('api.orders.store'), [
            'customer_id' => $this->customerId,
            'lines' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10]],
        ], ['Idempotency-Key' => 'order-real-session-auth'])->assertCreated();
    }

    public function test_browser_api_routes_enable_session_and_csrf_middleware(): void
    {
        $route = app('router')->getRoutes()->getByName('api.orders.store');

        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_confirmacion_es_idempotente_y_liberacion_puede_conservar_demanda_pendiente(): void
    {
        $orderId = $this->createOrder();
        $this->actingAs($this->operator)->postJson(route('api.orders.confirm', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-confirm-001'])->assertOk();
        $this->actingAs($this->operator)->postJson(route('api.orders.confirm', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-confirm-001'])->assertOk();
        $this->actingAs($this->operator)->postJson(route('api.orders.release', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-release-001'])
            ->assertOk()->assertJson(['status' => 'in_preparation']);
    }

    public function test_pedido_con_stock_limitado_conserva_faltante_y_registra_entrega_parcial_auditable(): void
    {
        EloquentStockBalance::create(['organization_id' => $this->organization->id, 'site_id' => $this->site->id, 'product_id' => $this->product->id, 'location' => 'A-01', 'quantity_on_hand' => 3, 'quantity_reserved' => 0, 'quantity_blocked' => 0, 'quantity_in_quarantine' => 0]);
        $orderId = $this->createOrder(5);
        $this->actingAs($this->operator)->postJson(route('api.orders.confirm', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-partial-confirm'])->assertOk();
        $this->actingAs($this->operator)->postJson(route('api.orders.release', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-partial-release'])->assertOk()->assertJson(['status' => 'in_preparation']);
        $lineId = (int) DB::table('order_lines')->where('order_id', $orderId)->value('id');

        $response = $this->actingAs($this->operator)->postJson(route('api.orders.fulfill', ['order' => $orderId]), [
            'lines' => [['order_line_id' => $lineId, 'quantity' => 5]],
        ], ['Idempotency-Key' => 'order-partial-dispatch-1']);

        $response->assertOk()->assertJsonPath('status', 'partially_fulfilled')->assertJsonPath('lines.0.quantity_fulfilled', 3)->assertJsonPath('lines.0.quantity_remaining', 2);
        $this->actingAs($this->operator)->postJson(route('api.orders.fulfill', ['order' => $orderId]), [
            'lines' => [['order_line_id' => $lineId, 'quantity' => 5]],
        ], ['Idempotency-Key' => 'order-partial-dispatch-1'])->assertOk()->assertJsonPath('lines.0.quantity_fulfilled', 3);
        $this->assertDatabaseHas('order_lines', ['id' => $lineId, 'quantity_ordered' => 5, 'quantity_fulfilled' => 3, 'quantity_remaining' => 2, 'status' => 'partially_fulfilled']);
        $this->assertDatabaseHas('stock_balances', ['product_id' => $this->product->id, 'quantity_on_hand' => 0]);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $this->product->id, 'movement_type' => 'issue', 'quantity' => -3, 'reference_type' => 'order', 'reference_document' => (string) $orderId]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'orders.order.fulfill', 'subject_type' => 'order', 'subject_id' => $orderId]);
        $this->assertSame(1, DB::table('stock_movements')->where('reference_type', 'order')->where('reference_document', (string) $orderId)->count());
    }

    public function test_liberacion_cambia_estado_con_stock_y_cancelacion_posterior_es_rechazada(): void
    {
        EloquentStockBalance::create(['organization_id' => $this->organization->id, 'site_id' => $this->site->id, 'product_id' => $this->product->id, 'location' => 'A-01', 'quantity_on_hand' => 10, 'quantity_reserved' => 0, 'quantity_blocked' => 0, 'quantity_in_quarantine' => 0]);
        $orderId = $this->createOrder();
        $this->actingAs($this->operator)->postJson(route('api.orders.confirm', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-confirm-002'])->assertOk();
        $this->actingAs($this->operator)->postJson(route('api.orders.release', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-release-002'])->assertOk()->assertJson(['status' => 'in_preparation']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'orders.order.confirm', 'subject_type' => 'order']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'orders.order.release', 'subject_type' => 'order']);
        $this->actingAs($this->operator)->postJson(route('api.orders.cancel', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-cancel-001'])->assertStatus(409);
    }

    public function test_pedido_draft_puede_cancelarse_antes_de_liberar(): void
    {
        $orderId = $this->createOrder();
        $this->actingAs($this->operator)->postJson(route('api.orders.cancel', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-cancel-before-release'])
            ->assertOk()->assertJson(['status' => 'cancelled']);
    }

    public function test_release_requiere_resultado_de_pago_si_el_pedido_lo_declara(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.orders.store'), [
            'customer_id' => $this->customerId, 'payment_required' => true,
            'lines' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10]],
        ], ['Idempotency-Key' => 'order-payment-001']);
        $orderId = (int) $response->assertCreated()->json('order_id');
        $this->actingAs($this->operator)->postJson(route('api.orders.confirm', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-payment-confirm'])->assertOk();

        $this->actingAs($this->operator)->postJson(route('api.orders.release', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-payment-release-before'])
            ->assertStatus(409)->assertJson(['error' => 'payment_pending']);

        $this->actingAs($this->operator)->postJson(route('api.orders.payment-result', ['order' => $orderId]), [
            'status' => 'rejected', 'payment_reference' => 'PAY-REJECTED',
        ], ['Idempotency-Key' => 'order-payment-result-rejected'])->assertOk()->assertJson(['payment_status' => 'rejected']);
        $this->actingAs($this->operator)->postJson(route('api.orders.release', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-payment-release-rejected'])
            ->assertStatus(409)->assertJson(['error' => 'payment_rejected']);

        $this->grantPaymentVerificationPermission();
        $this->actingAs($this->operator)->postJson(route('api.orders.payment-result', ['order' => $orderId]), [
            'status' => 'authorized', 'payment_reference' => 'PAY-AUTHORIZED',
        ], ['Idempotency-Key' => 'order-payment-result-authorized'])->assertOk()->assertJson(['payment_status' => 'authorized']);
    }

    public function test_payment_result_rejects_reuse_of_idempotency_key_with_different_payload(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.orders.store'), [
            'customer_id' => $this->customerId, 'payment_required' => true,
            'lines' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10]],
        ], ['Idempotency-Key' => 'order-payment-idem-create']);
        $orderId = (int) $response->assertCreated()->json('order_id');
        $this->grantPaymentVerificationPermission();
        $this->actingAs($this->operator)->postJson(route('api.orders.confirm', ['order' => $orderId]), [], ['Idempotency-Key' => 'order-payment-idem-confirm'])->assertOk();

        $this->actingAs($this->operator)->postJson(route('api.orders.payment-result', ['order' => $orderId]), [
            'status' => 'authorized', 'payment_reference' => 'PAY-IDEM-1',
        ], ['Idempotency-Key' => 'payment-result-idem-001'])->assertOk();

        $this->actingAs($this->operator)->postJson(route('api.orders.payment-result', ['order' => $orderId]), [
            'status' => 'rejected', 'payment_reference' => 'PAY-IDEM-2',
        ], ['Idempotency-Key' => 'payment-result-idem-001'])->assertStatus(409)->assertJson(['error' => 'idempotency_conflict']);

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'payment_status' => 'authorized', 'payment_reference' => 'PAY-IDEM-1']);
    }

    public function test_payment_authorization_requires_a_separate_manual_verification_permission(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.orders.store'), [
            'customer_id' => $this->customerId, 'payment_required' => true,
            'lines' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10]],
        ], ['Idempotency-Key' => 'order-payment-authz-create']);
        $orderId = (int) $response->assertCreated()->json('order_id');

        $this->actingAs($this->operator)->postJson(route('api.orders.payment-result', ['order' => $orderId]), [
            'status' => 'authorized', 'payment_reference' => 'BANK-REFERENCE-1',
        ], ['Idempotency-Key' => 'payment-authz-without-verify'])->assertForbidden();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'payment_status' => 'pending']);
    }

    private function createOrder(float $quantity = 2): int
    {
        return (int) $this->actingAs($this->operator)->postJson(route('api.orders.store'), ['customer_id' => $this->customerId, 'lines' => [['product_id' => $this->product->id, 'quantity' => $quantity, 'unit_price' => 10]]], ['Idempotency-Key' => 'order-'.uniqid()])->assertCreated()->json('order_id');
    }

    private function grantPaymentVerificationPermission(): void
    {
        $permission = EloquentPermission::create(['name' => 'Verificar pago manualmente', 'slug' => 'orders.payment.verify', 'action' => 'verify', 'module' => 'orders']);
        $this->operator->roles()->first()->permissions()->attach($permission->id);
    }
}
