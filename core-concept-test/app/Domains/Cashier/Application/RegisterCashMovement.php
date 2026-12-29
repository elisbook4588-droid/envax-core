<?php

namespace App\Domains\Cashier\Application;

use App\Domains\Cashier\Infrastructure\EloquentCashMovement;
use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Core\Application\AuditLogger;
use Illuminate\Support\Facades\DB;

class RegisterCashMovement
{
    public function __construct(private AuditLogger $auditLogger) {}

    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        $fingerprint = hash('sha256', json_encode([
            'session_id' => $input['session_id'], 'movement_type' => $input['movement_type'],
            'amount' => (float) $input['amount'], 'description' => $input['description'],
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($input, $fingerprint): array {
            $existing = EloquentCashMovement::query()->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if ($existing->idempotency_fingerprint !== $fingerprint) {
                    throw new CashOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro contenido.');
                }

                return ['movement_id' => (int) $existing->id, 'session_id' => (int) $existing->cash_session_id];
            }

            $session = EloquentCashSession::query()->whereKey($input['session_id'])
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->lockForUpdate()->first();
            if (! $session) {
                throw new CashOperationException('cash_session_not_found', 'La sesión de caja no existe en el contexto actual.');
            }
            if ($session->status !== 'open') {
                throw new CashOperationException('cash_session_not_open', 'La sesión de caja no está abierta.');
            }
            if (($input['require_session_owner'] ?? false) && (int) $session->user_id !== (int) $input['user_id']) {
                throw new CashOperationException('cash_session_not_owner', 'Solo el cajero responsable puede registrar movimientos.');
            }

            $amount = (float) $input['amount'];
            if ($amount <= 0) {
                throw new CashOperationException('invalid_amount', 'El monto debe ser mayor que cero.');
            }
            $delta = $input['movement_type'] === 'income' ? $amount : -$amount;
            $movement = EloquentCashMovement::create([
                'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'],
                'cash_session_id' => $session->id, 'movement_type' => $input['movement_type'], 'amount' => $amount,
                'currency' => $input['currency'] ?? 'USD', 'description' => $input['description'],
                'reference_document' => $input['reference_document'] ?? null, 'reference_type' => $input['reference_type'] ?? null,
                'user_id' => $input['user_id'], 'occurred_at' => now(),
                'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint,
            ]);
            $session->expected_amount = (float) $session->expected_amount + $delta;
            $session->save();
            $this->auditLogger->log('cash.movement.registered', ['organization_id' => $session->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'cash_movement', 'subject_id' => $movement->id], [], ['movement_type' => $movement->movement_type, 'amount' => (float) $movement->amount, 'cash_session_id' => $session->id]);

            return ['movement_id' => (int) $movement->id, 'session_id' => (int) $session->id, 'expected_amount' => (float) $session->expected_amount];
        });
    }
}
