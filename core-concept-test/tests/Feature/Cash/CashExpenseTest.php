<?php

namespace Tests\Feature\Cash;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CashExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private User $approver;

    private int $sessionId;

    protected function setUp(): void
    {
        parent::setUp();
        $organization = EloquentOrganization::create(['name' => 'Org gastos', 'slug' => 'org-gastos', 'currency' => 'USD', 'timezone' => 'America/Bogota']);
        $site = EloquentSite::create(['organization_id' => $organization->id, 'name' => 'Sede gastos', 'slug' => 'sede-gastos', 'timezone' => 'America/Bogota', 'is_active' => true]);
        $openSession = EloquentPermission::create(['name' => 'Abrir caja', 'slug' => 'cash.sessions.create', 'module' => 'cash', 'action' => 'create']);
        $create = EloquentPermission::create(['name' => 'Solicitar gasto', 'slug' => 'cash.expenses.create', 'module' => 'cash', 'action' => 'create']);
        $approve = EloquentPermission::create(['name' => 'Aprobar gasto', 'slug' => 'cash.expenses.approve', 'module' => 'cash', 'action' => 'approve']);
        $movement = EloquentPermission::create(['name' => 'Registrar movimiento', 'slug' => 'cash.movements.create', 'module' => 'cash', 'action' => 'create']);
        $view = EloquentPermission::create(['name' => 'Consultar caja', 'slug' => 'cash.sessions.view', 'module' => 'cash', 'action' => 'view']);

        $cashierRole = EloquentRole::create(['organization_id' => $organization->id, 'name' => 'Cajero gastos', 'slug' => 'cash-expense-cashier']);
        $cashierRole->permissions()->attach([$openSession->id, $create->id, $movement->id]);
        $approverRole = EloquentRole::create(['organization_id' => $organization->id, 'name' => 'Supervisor gastos', 'slug' => 'cash-expense-approver']);
        $approverRole->permissions()->attach([$approve->id, $movement->id, $view->id]);
        $this->cashier = $this->userInContext($organization->id, $site->id, $cashierRole);
        $this->approver = $this->userInContext($organization->id, $site->id, $approverRole);

        $response = $this->actingAs($this->cashier)->postJson(route('api.cash.sessions.open'), ['opening_amount' => 100, 'currency' => 'USD'], ['Idempotency-Key' => 'expense-cash-open']);
        $response->assertCreated();
        $this->sessionId = (int) $response->json('session_id');
    }

    public function test_expense_is_pending_until_independent_approver_posts_one_cash_movement(): void
    {
        $request = ['category' => 'supplies', 'amount' => 12.5, 'description' => 'Insumos ficticios', 'evidence' => 'local://receipt-1'];
        $created = $this->actingAs($this->cashier)->postJson(route('api.cash.expenses.store', ['session' => $this->sessionId]), $request, ['Idempotency-Key' => 'expense-request-1']);
        $created->assertCreated()->assertJson(['status' => 'pending_review']);
        $expenseId = (int) $created->json('expense_id');
        $this->assertDatabaseHas('cash_sessions', ['id' => $this->sessionId, 'expected_amount' => 100]);

        $approved = $this->actingAs($this->approver)->postJson(route('api.cash.expenses.approve', ['expense' => $expenseId]), [], ['Idempotency-Key' => 'expense-approval-1']);
        $approved->assertOk()->assertJson(['status' => 'approved']);
        $this->assertDatabaseHas('cash_sessions', ['id' => $this->sessionId, 'expected_amount' => 87.5]);
        $this->assertDatabaseHas('cash_movements', ['cash_session_id' => $this->sessionId, 'movement_type' => 'expense', 'amount' => 12.5, 'reference_type' => 'cash_expense', 'reference_document' => (string) $expenseId]);
        $this->assertDatabaseHas('cash_expenses', ['id' => $expenseId, 'status' => 'approved', 'approved_by' => $this->approver->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.expense.requested', 'subject_type' => 'cash_expense', 'subject_id' => $expenseId]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.expense.approved', 'subject_type' => 'cash_expense', 'subject_id' => $expenseId]);

        $this->actingAs($this->approver)->postJson(route('api.cash.expenses.approve', ['expense' => $expenseId]), [], ['Idempotency-Key' => 'expense-approval-1'])->assertOk();
        $this->assertDatabaseCount('cash_movements', 1);
        $this->assertDatabaseHas('cash_sessions', ['id' => $this->sessionId, 'expected_amount' => 87.5]);
    }

    public function test_request_is_idempotent_and_creator_cannot_approve_own_expense(): void
    {
        $payload = ['category' => 'transport', 'amount' => 5, 'description' => 'Traslado local'];
        $first = $this->actingAs($this->cashier)->postJson(route('api.cash.expenses.store', ['session' => $this->sessionId]), $payload, ['Idempotency-Key' => 'expense-request-idem']);
        $second = $this->actingAs($this->cashier)->postJson(route('api.cash.expenses.store', ['session' => $this->sessionId]), $payload, ['Idempotency-Key' => 'expense-request-idem']);
        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame($first->json('expense_id'), $second->json('expense_id'));
        $this->assertDatabaseCount('cash_expenses', 1);
        $this->actingAs($this->cashier)->postJson(route('api.cash.expenses.store', ['session' => $this->sessionId]), array_merge($payload, ['amount' => 6]), ['Idempotency-Key' => 'expense-request-idem'])->assertStatus(409);
        $this->actingAs($this->cashier)->postJson(route('api.cash.expenses.approve', ['expense' => $first->json('expense_id')]), [], ['Idempotency-Key' => 'self-approve'])->assertForbidden();
    }

    public function test_private_receipt_support_persists_and_download_is_authorized(): void
    {
        Storage::fake('local');
        $response = $this->actingAs($this->cashier)->post(
            route('api.cash.expenses.store', ['session' => $this->sessionId]),
            [
                'category' => 'supplies', 'amount' => 4, 'description' => 'Recibo de prueba',
                'support' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
            ],
            ['Accept' => 'application/json', 'Idempotency-Key' => 'expense-support-001'],
        );

        $response->assertCreated();
        $expenseId = (int) $response->json('expense_id');
        $path = (string) DB::table('cash_expenses')->where('id', $expenseId)->value('support_path');
        $this->assertNotSame('', $path);
        Storage::disk('local')->assertExists($path);
        $this->actingAs($this->approver)->get(route('api.cash.expenses.support', ['expense' => $expenseId]))->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.expense.requested', 'subject_id' => $expenseId]);
    }

    private function userInContext(int $organizationId, int $siteId, EloquentRole $role): User
    {
        $user = User::factory()->create(['organization_id' => $organizationId, 'current_site_id' => $siteId]);
        $user->roles()->attach($role);
        DB::table('organization_user')->insert(['organization_id' => $organizationId, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('site_user')->insert(['site_id' => $siteId, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }
}
