<?php

namespace Tests\Feature\Cash;

use App\Domains\Cashier\Infrastructure\EloquentCashCount;
use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashSessionTest extends TestCase
{
    use RefreshDatabase;

    private EloquentOrganization $organization;

    private EloquentSite $site;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = EloquentOrganization::create([
            'name' => 'Organización Caja', 'slug' => 'org-caja', 'currency' => 'USD', 'timezone' => 'America/Bogota',
        ]);
        $this->site = EloquentSite::create([
            'organization_id' => $this->organization->id, 'name' => 'Sede Caja', 'slug' => 'sede-caja',
            'timezone' => 'America/Bogota', 'is_active' => true,
        ]);

        $permissions = collect([
            ['name' => 'Abrir caja', 'slug' => 'cash.sessions.create', 'action' => 'create'],
            ['name' => 'Mover caja', 'slug' => 'cash.movements.create', 'action' => 'create'],
            ['name' => 'Contar caja', 'slug' => 'cash.counts.create', 'action' => 'create'],
            ['name' => 'Consultar caja', 'slug' => 'cash.sessions.view', 'action' => 'view'],
            ['name' => 'Entregar turno de caja', 'slug' => 'cash.sessions.handoff', 'action' => 'handoff'],
            ['name' => 'Revisar caja', 'slug' => 'cash.counts.approve', 'action' => 'approve'],
        ])->map(fn (array $permission) => EloquentPermission::create($permission + ['module' => 'cash']))->all();

        $role = EloquentRole::create([
            'organization_id' => $this->organization->id, 'name' => 'Cajero', 'slug' => 'cashier',
        ]);
        $role->permissions()->attach(collect(array_slice($permissions, 0, 5))->map(fn ($permission) => $permission->id)->all());

        $this->cashier = User::factory()->create([
            'organization_id' => $this->organization->id, 'current_site_id' => $this->site->id,
        ]);
        $this->cashier->roles()->attach($role);
        DB::table('organization_user')->insert([
            'organization_id' => $this->organization->id, 'user_id' => $this->cashier->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('site_user')->insert([
            'site_id' => $this->site->id, 'user_id' => $this->cashier->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_cajero_puede_abrir_una_sesion_idempotente(): void
    {
        $payload = ['opening_amount' => 100, 'currency' => 'USD'];
        $headers = ['Idempotency-Key' => 'cash-open-001'];

        $first = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.open'), $payload, $headers);
        $second = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.open'), $payload, $headers);

        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame($first->json(), $second->json());
        $this->assertDatabaseCount('cash_sessions', 1);
        $this->assertDatabaseHas('cash_sessions', [
            'status' => 'open', 'opening_amount' => 100, 'expected_amount' => 100,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.session.opened', 'subject_type' => 'cash_session']);
    }

    public function test_pos_puede_consultar_sesion_abierta_de_su_sede(): void
    {
        $sessionId = $this->openSession();

        $this->actingAs($this->cashier)->getJson(route('api.cash.sessions.current'))
            ->assertOk()
            ->assertJsonPath('session.session_id', $sessionId)
            ->assertJsonPath('session.status', 'open')
            ->assertJsonPath('session.opening_amount', 100)
            ->assertJsonPath('session.expected_amount', 100);
    }

    public function test_pos_current_session_is_null_when_no_session_is_open(): void
    {
        $this->actingAs($this->cashier)->getJson(route('api.cash.sessions.current'))
            ->assertOk()
            ->assertJson(['success' => true, 'session' => null]);
    }

    public function test_history_lists_sessions_and_detail_includes_posted_movements(): void
    {
        $sessionId = $this->openSession();
        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.movements.store', ['session' => $sessionId]), [
            'movement_type' => 'income', 'amount' => 25, 'description' => 'Ingreso de prueba', 'currency' => 'USD',
        ], ['Idempotency-Key' => 'cash-history-movement'])->assertCreated();

        $this->actingAs($this->cashier)->getJson(route('api.cash.sessions.index'))
            ->assertOk()->assertJsonPath('sessions.0.session_id', $sessionId);
        $this->actingAs($this->cashier)->getJson(route('api.cash.sessions.show', ['session' => $sessionId]))
            ->assertOk()->assertJsonPath('session.expected_amount', 125)
            ->assertJsonPath('movements.0.description', 'Ingreso de prueba');
    }

    public function test_only_the_assigned_cashier_can_post_manual_operations(): void
    {
        $sessionId = $this->openSession();
        $otherCashier = User::factory()->create([
            'organization_id' => $this->organization->id,
            'current_site_id' => $this->site->id,
        ]);
        $otherCashier->roles()->attach($this->cashier->roles()->firstOrFail());
        DB::table('organization_user')->insert([
            'organization_id' => $this->organization->id, 'user_id' => $otherCashier->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('site_user')->insert([
            'site_id' => $this->site->id, 'user_id' => $otherCashier->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($otherCashier)->postJson(
            route('api.cash.sessions.movements.store', ['session' => $sessionId]),
            ['movement_type' => 'income', 'amount' => 25, 'description' => 'No asignado'],
            ['Idempotency-Key' => 'cash-wrong-owner-movement'],
        )->assertForbidden();

        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'user_id' => $this->cashier->id, 'expected_amount' => 100]);
        $this->assertDatabaseCount('cash_movements', 0);
    }

    public function test_consultar_sesion_actual_requiere_permiso_de_lectura(): void
    {
        $user = User::factory()->create([
            'organization_id' => $this->organization->id,
            'current_site_id' => $this->site->id,
        ]);
        DB::table('organization_user')->insert([
            'organization_id' => $this->organization->id, 'user_id' => $user->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('site_user')->insert([
            'site_id' => $this->site->id, 'user_id' => $user->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user)->getJson(route('api.cash.sessions.current'))->assertForbidden();
    }

    public function test_arqueo_por_denominaciones_calcula_y_persiste_el_total(): void
    {
        $sessionId = $this->openSession();
        $response = $this->actingAs($this->cashier)->postJson(
            route('api.cash.sessions.counts.store', ['session' => $sessionId]),
            ['denominations' => [
                ['denomination' => 1000, 'count' => 2],
                ['denomination' => 500, 'count' => 1],
            ]],
            ['Idempotency-Key' => 'cash-count-denominations-001'],
        );

        $response->assertCreated()->assertJson(['difference' => 2400]);
        $this->assertDatabaseHas('cash_counts', [
            'id' => $response->json('count_id'), 'declared_amount' => 2500, 'status' => 'pending_review',
        ]);
        $this->assertEquals([
            ['denomination' => 500.0, 'count' => 1],
            ['denomination' => 1000.0, 'count' => 2],
        ], EloquentCashCount::query()->findOrFail($response->json('count_id'))->denominations);
        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.open'), [
            'opening_amount' => 50,
        ], ['Idempotency-Key' => 'cash-open-during-review'])->assertStatus(409);
    }

    public function test_arqueo_rechaza_total_que_no_coincide_con_denominaciones(): void
    {
        $sessionId = $this->openSession();
        $this->actingAs($this->cashier)->postJson(
            route('api.cash.sessions.counts.store', ['session' => $sessionId]),
            ['declared_amount' => 100, 'denominations' => [['denomination' => 500, 'count' => 1]]],
            ['Idempotency-Key' => 'cash-count-denominations-mismatch'],
        )->assertUnprocessable()->assertJson(['error' => 'denomination_total_mismatch']);
    }

    public function test_relevo_con_conteo_exacto_cambia_el_cajero_responsable_y_deja_auditoria(): void
    {
        $sessionId = $this->openSession();
        $receiver = User::factory()->create([
            'organization_id' => $this->organization->id,
            'current_site_id' => $this->site->id,
        ]);
        $receiver->roles()->attach(EloquentRole::query()->where('slug', 'cashier')->firstOrFail());
        DB::table('organization_user')->insert([
            'organization_id' => $this->organization->id, 'user_id' => $receiver->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('site_user')->insert([
            'site_id' => $this->site->id, 'user_id' => $receiver->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->cashier)->postJson(
            route('api.cash.sessions.handoff', ['session' => $sessionId]),
            ['to_user_id' => $receiver->id, 'denominations' => [['denomination' => 100, 'count' => 1]]],
            ['Idempotency-Key' => 'cash-handoff-exact-001'],
        );

        $response->assertCreated()->assertJson(['status' => 'accepted', 'difference' => 0]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'user_id' => $receiver->id, 'status' => 'open']);
        $this->assertDatabaseHas('cash_handoffs', ['id' => $response->json('handoff_id'), 'from_user_id' => $this->cashier->id, 'to_user_id' => $receiver->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.session.handed_off', 'subject_id' => $sessionId]);
    }

    public function test_relevo_con_diferencia_sin_permiso_de_supervisor_no_cambia_el_turno(): void
    {
        $sessionId = $this->openSession();
        $receiver = User::factory()->create([
            'organization_id' => $this->organization->id,
            'current_site_id' => $this->site->id,
        ]);
        $receiver->roles()->attach(EloquentRole::query()->where('slug', 'cashier')->firstOrFail());
        DB::table('organization_user')->insert([
            'organization_id' => $this->organization->id, 'user_id' => $receiver->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('site_user')->insert([
            'site_id' => $this->site->id, 'user_id' => $receiver->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->cashier)->postJson(
            route('api.cash.sessions.handoff', ['session' => $sessionId]),
            ['to_user_id' => $receiver->id, 'denominations' => [['denomination' => 500, 'count' => 1]]],
            ['Idempotency-Key' => 'cash-handoff-difference-001'],
        )->assertForbidden();

        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'user_id' => $this->cashier->id, 'status' => 'open']);
        $this->assertDatabaseCount('cash_handoffs', 0);
    }

    public function test_no_se_puede_abrir_dos_sesiones_activas_en_la_misma_sede(): void
    {
        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.open'), [
            'opening_amount' => 50,
        ], ['Idempotency-Key' => 'cash-open-002'])->assertCreated();

        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.open'), [
            'opening_amount' => 75,
        ], ['Idempotency-Key' => 'cash-open-003'])->assertStatus(409)
            ->assertJson(['error' => 'cash_session_already_open']);
    }

    public function test_movimiento_actualiza_el_esperado_y_no_acepta_monto_cero(): void
    {
        $sessionId = $this->openSession();

        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.movements.store', ['session' => $sessionId]), [
            'movement_type' => 'income', 'amount' => 25, 'description' => 'Venta',
        ], ['Idempotency-Key' => 'cash-movement-001'])->assertCreated();

        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'expected_amount' => 125]);
        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.movements.store', ['session' => $sessionId]), [
            'movement_type' => 'expense', 'amount' => 0, 'description' => 'Inválido',
        ], ['Idempotency-Key' => 'cash-movement-002'])->assertStatus(422);
        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.movements.store', ['session' => $sessionId]), [
            'movement_type' => 'expense', 'amount' => 10, 'description' => 'Debe pasar por aprobación de gasto',
        ], ['Idempotency-Key' => 'cash-movement-expense-bypass'])->assertUnprocessable();
    }

    public function test_reversion_crea_un_movimiento_compensatorio_sin_editar_el_original(): void
    {
        $sessionId = $this->openSession();
        $movement = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.movements.store', ['session' => $sessionId]), [
            'movement_type' => 'income', 'amount' => 25, 'description' => 'Venta a revertir',
        ], ['Idempotency-Key' => 'cash-movement-reversible'])->assertCreated();
        $movementId = (int) $movement->json('movement_id');

        $this->actingAs($this->cashier)->postJson(route('api.cash.movements.reverse', ['movement' => $movementId]), [], ['Idempotency-Key' => 'cash-reversal-001'])->assertCreated();
        $this->assertDatabaseHas('cash_movements', ['id' => $movementId, 'movement_type' => 'income', 'reference_type' => null]);
        $this->assertDatabaseHas('cash_movements', ['reference_document' => (string) $movementId, 'reference_type' => 'cash_movement_reversal', 'movement_type' => 'expense']);
        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'expected_amount' => 100]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.movement.reversed', 'subject_type' => 'cash_movement']);
    }

    public function test_cierre_registra_conteo_y_aprobacion_cierra_la_sesion(): void
    {
        $sessionId = $this->openSession();
        $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.movements.store', ['session' => $sessionId]), [
            'movement_type' => 'income', 'amount' => 20, 'description' => 'Venta',
        ], ['Idempotency-Key' => 'cash-movement-003'])->assertCreated();

        $count = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.counts.store', ['session' => $sessionId]), [
            'declared_amount' => 120, 'evidence' => 'foto-arqueo-001',
        ], ['Idempotency-Key' => 'cash-count-001'])->assertCreated();

        $countId = (int) $count->json('count_id');
        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'status' => 'pending_review']);
        $this->actingAs($this->cashier)->postJson(route('api.cash.counts.approve', ['count' => $countId]), [], ['Idempotency-Key' => 'cash-approve-001'])
            ->assertOk()->assertJson(['status' => 'approved']);
        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'status' => 'closed', 'declared_amount' => 120, 'difference' => 0]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.count.registered', 'subject_type' => 'cash_count']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.count.approved', 'subject_type' => 'cash_count']);
    }

    public function test_cierre_con_diferencia_requiere_autorizacion_distinta(): void
    {
        $sessionId = $this->openSession();
        $count = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.counts.store', ['session' => $sessionId]), [
            'declared_amount' => 90,
        ], ['Idempotency-Key' => 'cash-count-002'])->assertCreated();

        $this->actingAs($this->cashier)->postJson(route('api.cash.counts.approve', ['count' => $count->json('count_id')]), [], ['Idempotency-Key' => 'cash-approve-002'])
            ->assertForbidden();
    }

    public function test_revisor_con_permiso_puede_aprobar_una_diferencia(): void
    {
        $sessionId = $this->openSession();
        $count = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.counts.store', ['session' => $sessionId]), [
            'declared_amount' => 90,
        ], ['Idempotency-Key' => 'cash-count-reviewer'])->assertCreated();

        $permission = EloquentPermission::where('slug', 'cash.counts.approve')->firstOrFail();
        $role = EloquentRole::create(['organization_id' => $this->organization->id, 'name' => 'Supervisor Caja', 'slug' => 'cash-supervisor']);
        $role->permissions()->attach($permission->id);
        $reviewer = User::factory()->create(['organization_id' => $this->organization->id, 'current_site_id' => $this->site->id]);
        $reviewer->roles()->attach($role);
        DB::table('organization_user')->insert(['organization_id' => $this->organization->id, 'user_id' => $reviewer->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('site_user')->insert(['site_id' => $this->site->id, 'user_id' => $reviewer->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($reviewer)->postJson(route('api.cash.counts.approve', ['count' => $count->json('count_id')]), [], ['Idempotency-Key' => 'cash-approve-reviewer'])
            ->assertOk()->assertJson(['status' => 'approved']);
        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'status' => 'closed', 'difference' => -10]);
    }

    private function openSession(): int
    {
        $response = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.open'), [
            'opening_amount' => 100,
        ], ['Idempotency-Key' => 'open-'.uniqid()]);

        $response->assertCreated();

        return (int) $response->json('session_id');
    }
}
