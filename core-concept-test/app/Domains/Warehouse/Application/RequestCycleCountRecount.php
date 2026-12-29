<?php

namespace App\Domains\Warehouse\Application;

use App\Domains\Core\Infrastructure\EloquentAuditLog;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Marca la evidencia para reconteo; no crea una segunda sesión ni modifica stock. */
class RequestCycleCountRecount
{
    public function __construct(private EloquentStockRepository $repository) {}

    /** @return array{countId:int,status:string} */
    public function execute(int $countId, int $organizationId, int $siteId, int $reviewerId, string $idempotencyKey): array
    {
        if ($idempotencyKey === '') {
            throw new CycleCountReviewException('invalid_input', 'El header Idempotency-Key es requerido.');
        }

        return DB::transaction(function () use ($countId, $organizationId, $siteId, $reviewerId, $idempotencyKey): array {
            $count = $this->repository->findCycleCountForUpdate($organizationId, $siteId, $countId);
            if (! $count) {
                throw new CycleCountReviewException('not_found', 'El conteo no existe en el contexto actual.');
            }
            if ($count->recount_idempotency_key === $idempotencyKey && $count->status === 'recount_requested') {
                return ['countId' => $countId, 'status' => 'recount_requested'];
            }
            if ($count->status !== 'pending_review') {
                throw new CycleCountReviewException('invalid_state', 'Sólo se puede solicitar reconteo desde pending_review.');
            }

            $now = Carbon::now();
            $this->repository->markCycleCountRecountRequested($countId, $reviewerId, $now, $idempotencyKey);
            EloquentAuditLog::create([
                'organization_id' => $organizationId,
                'user_id' => $reviewerId,
                'action' => 'warehouse.cycle_count.recount_requested',
                'subject_type' => 'cycle_count',
                'subject_id' => $countId,
                'subject_reference' => (string) $countId,
                'new_values' => json_encode(['status' => 'recount_requested'], JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);

            return ['countId' => $countId, 'status' => 'recount_requested'];
        });
    }
}
