<?php

namespace App\Domains\Cashier\Application;

use App\Domains\Cashier\Infrastructure\EloquentCashMovement;
use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Core\Application\AuditLogger;
use Illuminate\Support\Facades\DB;

class ReverseCashMovement
{
    public function __construct(private AuditLogger $auditLogger) {}
    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        $fingerprint = hash('sha256', json_encode(['movement_id' => $input['movement_id']], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($input, $fingerprint): array {
            $existing = EloquentCashMovement::query()->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if ($existing->idempotency_fingerprint !== $fingerprint) {
                    throw new CashOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro contenido.');
                }
                return ['movement_id' => (int) $existing->id, 'reversed_movement_id' => (int) $existing->reference_document];
            }

            $original = EloquentCashMovement::query()->whereKey($input['movement_id'])
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])->lockForUpdate()->first();
            if (! $original) {
                throw new CashOperationException('cash_movement_not_found', 'El movimiento no existe en el contexto actual.');
            }
            if ($original->reference_type === 'cash_movement_reversal') {
                throw new CashOperationException('cash_movement_already_reversed', 'No se puede revertir una reversión.');
            }
            if (EloquentCashMovement::query()->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->where('reference_type', 'cash_movement_reversal')->where('reference_document', (string) $original->id)->exists()) {
                throw new CashOperationException('cash_movement_already_reversed', 'El movimiento ya fue revertido.');
            }

            $session = EloquentCashSession::query()->whereKey($original->cash_session_id)
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])->lockForUpdate()->first();
            if (! $session || $session->status !== 'open') {
                throw new CashOperationException('cash_session_not_open', 'La sesión de caja no está abierta.');
            }
            $reversalType = $original->movement_type === 'income' ? 'expense' : 'income';
            $reversal = EloquentCashMovement::create([
                'organization_id' => $original->organization_id, 'site_id' => $original->site_id, 'cash_session_id' => $original->cash_session_id,
                'movement_type' => $reversalType, 'amount' => $original->amount, 'currency' => $original->currency,
                'reference_document' => (string) $original->id, 'reference_type' => 'cash_movement_reversal',
                'description' => 'Reversión del movimiento #'.$original->id, 'user_id' => $input['user_id'], 'occurred_at' => now(),
                'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint,
            ]);
            $session->expected_amount = (float) $session->expected_amount + ($reversalType === 'income' ? (float) $original->amount : -(float) $original->amount);
            $session->save();
            $this->auditLogger->log('cash.movement.reversed', ['organization_id' => $session->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'cash_movement', 'subject_id' => $reversal->id], [], ['original_movement_id' => $original->id, 'reversal_movement_id' => $reversal->id]);
            return ['movement_id' => (int) $reversal->id, 'reversed_movement_id' => (int) $original->id, 'expected_amount' => (float) $session->expected_amount];
        });
    }
}
