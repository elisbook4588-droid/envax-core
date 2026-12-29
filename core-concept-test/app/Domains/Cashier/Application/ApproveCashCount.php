<?php

namespace App\Domains\Cashier\Application;

use App\Domains\Cashier\Infrastructure\EloquentCashCount;
use App\Domains\Core\Application\AuditLogger;
use Illuminate\Support\Facades\DB;

class ApproveCashCount
{
    public function __construct(private AuditLogger $auditLogger) {}
    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        return DB::transaction(function () use ($input): array {
            $count = EloquentCashCount::query()->whereKey($input['count_id'])
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->lockForUpdate()->first();
            if (! $count) {
                throw new CashOperationException('cash_count_not_found', 'El arqueo no existe en el contexto actual.');
            }
            if ($count->approval_idempotency_key === $input['idempotency_key']) {
                if ($count->approval_fingerprint !== $input['fingerprint']) {
                    throw new CashOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro contenido.');
                }
                return ['count_id' => (int) $count->id, 'status' => $count->status];
            }
            if ($count->status !== 'pending_review') {
                throw new CashOperationException('cash_count_not_pending', 'El arqueo ya fue revisado.');
            }
            $session = DB::table('cash_sessions')->where('id', $count->cash_session_id)->lockForUpdate()->first();
            if (! $session || $session->status !== 'pending_review') {
                throw new CashOperationException('cash_session_not_pending', 'La sesión no está pendiente de revisión.');
            }
            $count->status = 'approved';
            $count->reviewed_by = $input['user_id'];
            $count->reviewed_at = now();
            $count->approval_idempotency_key = $input['idempotency_key'];
            $count->approval_fingerprint = $input['fingerprint'];
            $count->save();
            DB::table('cash_sessions')->where('id', $session->id)->update(['status' => 'closed', 'closed_at' => now(), 'updated_at' => now()]);
            $this->auditLogger->log('cash.count.approved', ['organization_id' => $count->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'cash_count', 'subject_id' => $count->id], ['status' => 'pending_review'], ['status' => 'approved', 'cash_session_id' => $count->cash_session_id, 'difference' => (float) $count->difference]);
            return ['count_id' => (int) $count->id, 'status' => $count->status];
        });
    }
}
