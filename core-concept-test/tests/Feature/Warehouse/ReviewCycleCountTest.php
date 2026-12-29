<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Core\Infrastructure\EloquentAuditLog;
use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Domains\Warehouse\Infrastructure\EloquentCycleCount;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Domains\Warehouse\Infrastructure\EloquentStockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewCycleCountTest extends TestCase
{
    use RefreshDatabase;

    private EloquentOrganization $organization;
    private EloquentSite $site;
    private EloquentProduct $product;
    private User $operator;
    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = EloquentOrganization::create([
            'name' => 'Organización revisión', 'slug' => 'org-revision', 'currency' => 'USD', 'timezone' => 'America/Bogota',
        ]);
        $this->site = EloquentSite::create([
            'organization_id' => $this->organization->id, 'name' => 'Sede revisión', 'slug' => 'sede-revision', 'timezone' => 'America/Bogota',
        ]);

        $operatorPermission = EloquentPermission::create([
            'name' => 'Registrar conteos', 'slug' => 'warehouse.counts.create', 'module' => 'warehouse', 'action' => 'create',
        ]);
        $approvePermission = EloquentPermission::create([
            'name' => 'Aprobar conteos', 'slug' => 'warehouse.counts.approve', 'module' => 'warehouse', 'action' => 'approve',
        ]);
        $recountPermission = EloquentPermission::create([
            'name' => 'Solicitar reconteos', 'slug' => 'warehouse.counts.recount', 'module' => 'warehouse', 'action' => 'recount',
        ]);
        $viewPermission = EloquentPermission::create([
            'name' => 'Consultar conteos', 'slug' => 'warehouse.counts.view', 'module' => 'warehouse', 'action' => 'view',
        ]);

        $operatorRole = EloquentRole::create([
            'organization_id' => $this->organization->id, 'name' => 'Operador', 'slug' => 'operator-review',
        ]);
        $operatorRole->permissions()->attach($operatorPermission);
        $reviewerRole = EloquentRole::create([
            'organization_id' => $this->organization->id, 'name' => 'Revisor', 'slug' => 'reviewer-review',
        ]);
        $reviewerRole->permissions()->attach([$approvePermission->id, $recountPermission->id, $viewPermission->id]);

        $this->operator = $this->userWithContext('operator@example.com', $operatorRole);
        $this->reviewer = $this->userWithContext('reviewer@example.com', $reviewerRole);

        $this->product = EloquentProduct::create([
            'organization_id' => $this->organization->id, 'site_id' => $this->site->id,
            'sku' => 'REVIEW-001', 'name' => 'Producto revisión', 'uom' => 'UN', 'is_active' => true,
        ]);
        EloquentStockBalance::create([
            'organization_id' => $this->organization->id, 'site_id' => $this->site->id,
            'product_id' => $this->product->id, 'location' => 'A-01', 'quantity_on_hand' => 100,
            'quantity_reserved' => 0, 'quantity_blocked' => 0, 'quantity_in_quarantine' => 0,
        ]);
    }

    public function test_aprobar_conteo_pendiente_genera_ajuste_auditable_sin_editar_linea(): void
    {
        $countId = $this->createPendingCount(95);
        $lineBefore = DB::table('cycle_count_lines')->where('cycle_count_id', $countId)->first();

        $response = $this->actingAs($this->reviewer)->postJson(
            route('api.warehouse.counts.approve', ['count' => $countId]),
            [],
            ['Idempotency-Key' => 'approve-001'],
        );

        $response->assertOk()->assertJsonPath('status', 'approved')->assertJsonPath('movement_id', fn ($id) => is_int($id));
        $this->assertDatabaseHas('cycle_counts', ['id' => $countId, 'status' => 'approved', 'reviewed_by' => $this->reviewer->id]);
        $this->assertDatabaseHas('stock_movements', [
            'reference_type' => 'cycle_count_approval', 'reference_document' => (string) $countId,
            'movement_type' => 'adjustment', 'quantity' => -5, 'operator_id' => $this->reviewer->id,
        ]);
        $this->assertDatabaseHas('cycle_count_lines', (array) $lineBefore);
        $this->assertDatabaseHas('audit_logs', ['action' => 'warehouse.cycle_count.approved', 'subject_id' => $countId, 'user_id' => $this->reviewer->id]);
        $this->assertSame(95.0, (float) EloquentStockBalance::first()->quantity_on_hand);
    }

    public function test_no_se_puede_aprobar_dos_veces(): void
    {
        $countId = $this->createPendingCount(95);
        $headers = ['Idempotency-Key' => 'approve-once'];

        $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.approve', ['count' => $countId]), [], $headers)->assertOk();
        $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.approve', ['count' => $countId]), [], ['Idempotency-Key' => 'approve-twice'])->assertStatus(409);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_aprobacion_idempotente_devuelve_el_mismo_movimiento(): void
    {
        $countId = $this->createPendingCount(95);
        $headers = ['Idempotency-Key' => 'approve-retry'];
        $first = $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.approve', ['count' => $countId]), [], $headers);
        $second = $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.approve', ['count' => $countId]), [], $headers);

        $first->assertOk();
        $second->assertOk()->assertJson($first->json());
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_aprobacion_multilinea_devuelve_todos_los_movimientos_y_reintenta_la_misma_lista(): void
    {
        $secondProduct = EloquentProduct::create([
            'organization_id' => $this->organization->id, 'site_id' => $this->site->id,
            'sku' => 'REVIEW-002', 'name' => 'Segundo producto revisión', 'uom' => 'UN', 'is_active' => true,
        ]);
        EloquentStockBalance::create([
            'organization_id' => $this->organization->id, 'site_id' => $this->site->id,
            'product_id' => $secondProduct->id, 'location' => 'A-02', 'quantity_on_hand' => 40,
            'quantity_reserved' => 0, 'quantity_blocked' => 0, 'quantity_in_quarantine' => 0,
        ]);

        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'review-device-multi',
            'lines' => [
                ['product_id' => $this->product->id, 'location' => 'A-01', 'counted_quantity' => 95],
                ['product_id' => $secondProduct->id, 'location' => 'A-02', 'counted_quantity' => 35],
            ],
        ], ['Idempotency-Key' => 'count-multi-001']);
        $response->assertCreated();
        $countId = (int) $response->json('count_id');
        $lineIds = DB::table('cycle_count_lines')->where('cycle_count_id', $countId)->orderBy('id')->pluck('id')->all();

        $headers = ['Idempotency-Key' => 'approve-multi-001'];
        $first = $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.approve', ['count' => $countId]), [], $headers);
        $second = $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.approve', ['count' => $countId]), [], $headers);

        $first->assertOk()
            ->assertJsonPath('movement_ids', fn ($ids) => is_array($ids) && count($ids) === 2)
            ->assertJsonPath('movement_id', fn ($id) => is_int($id));
        $second->assertOk()->assertJson($first->json());

        $movementIds = $first->json('movement_ids');
        $this->assertSame($movementIds[0], $first->json('movement_id'));
        $this->assertCount(2, $movementIds);
        $this->assertSame(
            $movementIds,
            DB::table('stock_movements')->where('reference_document', (string) $countId)->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all(),
        );
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('cycle_count_lines', ['id' => $lineIds[0], 'cycle_count_id' => $countId]);
        $this->assertDatabaseHas('cycle_count_lines', ['id' => $lineIds[1], 'cycle_count_id' => $countId]);
    }

    public function test_solicitar_reconteo_solo_desde_pending_review(): void
    {
        $countId = $this->createPendingCount(95);
        $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.recount', ['count' => $countId]), [], ['Idempotency-Key' => 'recount-001'])
            ->assertOk()->assertJsonPath('status', 'recount_requested');
        $this->actingAs($this->reviewer)->postJson(route('api.warehouse.counts.recount', ['count' => $countId]), [], ['Idempotency-Key' => 'recount-002'])
            ->assertStatus(409);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'warehouse.cycle_count.recount_requested', 'subject_id' => $countId]);
    }

    public function test_acciones_rechazan_usuario_sin_permiso_o_contexto(): void
    {
        $countId = $this->createPendingCount(95);
        $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.approve', ['count' => $countId]), [], ['Idempotency-Key' => 'forbidden-approve'])->assertForbidden();

        $outsider = User::factory()->create(['organization_id' => $this->organization->id, 'current_site_id' => $this->site->id]);
        $this->actingAs($outsider)->postJson(route('api.warehouse.counts.recount', ['count' => $countId]), [], ['Idempotency-Key' => 'forbidden-recount'])->assertForbidden();
    }

    private function createPendingCount(float $countedQuantity): int
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'review-device',
            'lines' => [[
                'product_id' => $this->product->id, 'location' => 'A-01', 'counted_quantity' => $countedQuantity,
            ]],
        ], ['Idempotency-Key' => 'count-'.uniqid()]);

        $response->assertCreated();

        return (int) $response->json('count_id');
    }

    private function userWithContext(string $email, EloquentRole $role): User
    {
        $user = User::factory()->create([
            'email' => $email, 'organization_id' => $this->organization->id, 'current_site_id' => $this->site->id,
        ]);
        $user->roles()->attach($role);
        DB::table('organization_user')->insert(['organization_id' => $this->organization->id, 'user_id' => $user->id, 'is_owner' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('site_user')->insert(['site_id' => $this->site->id, 'user_id' => $user->id, 'is_default' => false, 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }
}
