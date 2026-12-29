<?php

namespace App\Domains\Cashier\Application;

use App\Domains\Cashier\Infrastructure\EloquentCashExpense;
use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Core\Application\AuditLogger;
use Illuminate\Support\Facades\DB;

class CashExpenseWorkflow
{
    public function __construct(private AuditLogger $auditLogger, private RegisterCashMovement $registerCashMovement) {}

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function request(array $input): array
    {
        $fingerprint = hash('sha256', json_encode([
            'session_id' => $input['session_id'], 'category' => $input['category'], 'amount' => (float) $input['amount'],
            'currency' => $input['currency'] ?? 'USD', 'description' => $input['description'], 'evidence' => $input['evidence'] ?? null,
            'support_sha256' => $input['support_sha256'] ?? null,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($input, $fingerprint): array {
            $existing = EloquentCashExpense::query()->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if ($existing->idempotency_fingerprint !== $fingerprint) {
                    throw new CashOperationException('idempotency_conflict', 'La clave ya fue usada con otro gasto.');
                }

                return ['expense_id' => (int) $existing->id, 'status' => $existing->status, 'replayed' => true];
            }

            $session = EloquentCashSession::query()->whereKey($input['session_id'])->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->lockForUpdate()->first();
            if (! $session) {
                throw new CashOperationException('cash_session_not_found', 'La sesión de caja no existe en el contexto actual.');
            }
            if ($session->status !== 'open') {
                throw new CashOperationException('cash_session_not_open', 'La sesión de caja no está abierta.');
            }
            if ((int) $session->user_id !== (int) $input['user_id']) {
                throw new CashOperationException('cash_session_not_owner', 'Solo el cajero responsable puede solicitar un gasto de su turno.');
            }
            if ((float) $input['amount'] <= 0) {
                throw new CashOperationException('invalid_amount', 'El monto debe ser mayor que cero.');
            }

            $expense = EloquentCashExpense::create([
                'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'cash_session_id' => $session->id,
                'created_by' => $input['user_id'], 'category' => $input['category'], 'amount' => $input['amount'],
                'currency' => $input['currency'] ?? 'USD', 'description' => $input['description'], 'evidence' => $input['evidence'] ?? null,
                'support_path' => $input['support_path'] ?? null,
                'status' => 'pending_review', 'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint,
            ]);
            $this->auditLogger->log('cash.expense.requested', ['organization_id' => $session->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'cash_expense', 'subject_id' => $expense->id], [], ['category' => $expense->category, 'amount' => (float) $expense->amount, 'cash_session_id' => $session->id, 'status' => $expense->status, 'support_attached' => $expense->support_path !== null]);

            return ['expense_id' => (int) $expense->id, 'status' => $expense->status, 'replayed' => false];
        });
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function approve(array $input): array
    {
        return DB::transaction(function () use ($input): array {
            $expense = EloquentCashExpense::query()->whereKey($input['expense_id'])->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->lockForUpdate()->first();
            if (! $expense) {
                throw new CashOperationException('cash_expense_not_found', 'El gasto no existe en el contexto actual.');
            }
            if ((int) $expense->created_by === (int) $input['user_id']) {
                throw new CashOperationException('cash_expense_self_approval', 'Quien solicita el gasto no puede aprobarlo.');
            }
            $fingerprint = hash('sha256', json_encode(['expense_id' => (int) $expense->id], JSON_THROW_ON_ERROR));
            if ($expense->status === 'approved') {
                if ($expense->approval_idempotency_key !== $input['idempotency_key'] || $expense->approval_fingerprint !== $fingerprint) {
                    throw new CashOperationException('cash_expense_not_pending', 'El gasto ya fue procesado.');
                }

                return ['expense_id' => (int) $expense->id, 'status' => 'approved', 'movement_id' => (int) $expense->cash_movement_id];
            }
            if ($expense->status !== 'pending_review') {
                throw new CashOperationException('cash_expense_not_pending', 'El gasto no está pendiente de aprobación.');
            }

            $movement = $this->registerCashMovement->execute([
                'organization_id' => $expense->organization_id, 'site_id' => $expense->site_id, 'user_id' => $input['user_id'],
                'session_id' => $expense->cash_session_id, 'movement_type' => 'expense', 'amount' => (float) $expense->amount,
                'currency' => $expense->currency, 'description' => $expense->description, 'reference_type' => 'cash_expense',
                'reference_document' => (string) $expense->id, 'idempotency_key' => 'cash-expense-'.$expense->id,
            ]);
            $expense->status = 'approved';
            $expense->approved_by = $input['user_id'];
            $expense->approval_idempotency_key = $input['idempotency_key'];
            $expense->approval_fingerprint = $fingerprint;
            $expense->cash_movement_id = $movement['movement_id'];
            $expense->save();
            $this->auditLogger->log('cash.expense.approved', ['organization_id' => $expense->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'cash_expense', 'subject_id' => $expense->id], [], ['amount' => (float) $expense->amount, 'cash_session_id' => $expense->cash_session_id, 'cash_movement_id' => $movement['movement_id'], 'status' => 'approved']);

            return ['expense_id' => (int) $expense->id, 'status' => 'approved', 'movement_id' => $movement['movement_id']];
        });
    }
}
