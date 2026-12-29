<?php

namespace App\Domains\Cashier\Application;

use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Core\Application\AuditLogger;
use Illuminate\Support\Facades\DB;

class OpenCashSession
{
    public function __construct(private AuditLogger $auditLogger) {}

    /** @param array{organization_id:int,site_id:int,user_id:int,opening_amount:float,currency?:string,idempotency_key:string} $input */
    public function execute(array $input): array
    {
        $fingerprint = hash('sha256', json_encode([
            'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'],
            'user_id' => $input['user_id'], 'opening_amount' => (float) $input['opening_amount'],
            'currency' => strtoupper($input['currency'] ?? 'COP'),
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($input, $fingerprint): array {
            $existingByKey = EloquentCashSession::query()
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existingByKey) {
                if ($existingByKey->idempotency_fingerprint !== $fingerprint) {
                    throw new CashOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro contenido.');
                }

                return $this->response($existingByKey);
            }

            if (EloquentCashSession::query()->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->whereIn('status', ['open', 'pending_review'])->exists()) {
                throw new CashOperationException('cash_session_already_open', 'Ya existe una sesión activa o pendiente de revisión en la sede.');
            }

            $amount = (float) $input['opening_amount'];
            if ($amount < 0) {
                throw new CashOperationException('invalid_amount', 'El monto inicial no puede ser negativo.');
            }

            $session = EloquentCashSession::create([
                'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'user_id' => $input['user_id'],
                'status' => 'open', 'opening_amount' => $amount, 'expected_amount' => $amount,
                'currency' => strtoupper($input['currency'] ?? 'COP'),
                'opened_at' => now(), 'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint,
            ]);
            $this->auditLogger->log('cash.session.opened', ['organization_id' => $session->organization_id, 'user_id' => $session->user_id, 'subject_type' => 'cash_session', 'subject_id' => $session->id], [], ['status' => $session->status, 'opening_amount' => (float) $session->opening_amount]);

            return $this->response($session);
        });
    }

    private function response(EloquentCashSession $session): array
    {
        return [
            'session_id' => (int) $session->id,
            'status' => $session->status,
            'opening_amount' => (float) $session->opening_amount,
            'expected_amount' => (float) $session->expected_amount,
            'currency' => strtoupper((string) $session->currency),
            'opened_at' => $session->opened_at?->toISOString(),
            'user_id' => (int) $session->user_id,
        ];
    }
}
