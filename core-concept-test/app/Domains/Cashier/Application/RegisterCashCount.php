<?php

namespace App\Domains\Cashier\Application;

use App\Domains\Cashier\Infrastructure\EloquentCashCount;
use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Core\Application\AuditLogger;
use Illuminate\Support\Facades\DB;

class RegisterCashCount
{
    public function __construct(private AuditLogger $auditLogger) {}
    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        $fingerprint = hash('sha256', json_encode([
            'session_id' => $input['session_id'], 'declared_amount' => (float) $input['declared_amount'],
            'evidence' => $input['evidence'] ?? null,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($input, $fingerprint): array {
            $existing = EloquentCashCount::query()->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if ($existing->idempotency_fingerprint !== $fingerprint) {
                    throw new CashOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro contenido.');
                }
                return ['count_id' => (int) $existing->id, 'status' => $existing->status, 'difference' => (float) $existing->difference];
            }
            $session = EloquentCashSession::query()->whereKey($input['session_id'])
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])->lockForUpdate()->first();
            if (! $session) {
                throw new CashOperationException('cash_session_not_found', 'La sesión de caja no existe en el contexto actual.');
            }
            if ($session->status !== 'open') {
                throw new CashOperationException('cash_session_not_open', 'La sesión de caja no está abierta.');
            }
            $declared = (float) $input['declared_amount'];
            if ($declared < 0) {
                throw new CashOperationException('invalid_amount', 'El monto contado no puede ser negativo.');
            }
            $expected = (float) $session->expected_amount;
            $count = EloquentCashCount::create([
                'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'cash_session_id' => $session->id,
                'counted_by' => $input['user_id'], 'declared_amount' => $declared, 'expected_amount' => $expected,
                'difference' => $declared - $expected, 'status' => 'pending_review', 'evidence' => $input['evidence'] ?? null,
                'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint,
            ]);
            $session->status = 'pending_review';
            $session->declared_amount = $declared;
            $session->difference = $declared - $expected;
            $session->save();
            $this->auditLogger->log('cash.count.registered', ['organization_id' => $session->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'cash_count', 'subject_id' => $count->id], [], ['expected_amount' => $expected, 'declared_amount' => $declared, 'difference' => $declared - $expected]);

            return ['count_id' => (int) $count->id, 'status' => $count->status, 'difference' => (float) $count->difference];
        });
    }
}
