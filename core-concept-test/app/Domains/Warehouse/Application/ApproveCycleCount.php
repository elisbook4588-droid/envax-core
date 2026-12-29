<?php

namespace App\Domains\Warehouse\Application;

use App\Domains\Core\Infrastructure\EloquentAuditLog;
use App\Domains\Warehouse\Domain\StockMovement;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Aprueba evidencia y materializa la diferencia como ajuste auditable. */
class ApproveCycleCount
{
    public function __construct(private EloquentStockRepository $repository) {}

    /**
     * @return array{countId:int,status:string,movementIds:list<int>,movementId:int}
     *
     * `movement_ids` es el contrato preferido porque una aprobación puede
     * materializar varios ajustes. `movement_id` se conserva como alias del
     * primer movimiento para compatibilidad con clientes anteriores.
     */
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

            if ($count->approval_idempotency_key === $idempotencyKey && $count->status === 'approved') {
                $movements = $this->repository->findCycleCountAdjustments($organizationId, $siteId, $countId);
                if ($movements->isNotEmpty()) {
                    $movementIds = $movements->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

                    return [
                        'countId' => $countId,
                        'status' => 'approved',
                        'movementIds' => $movementIds,
                        'movementId' => $movementIds[0],
                    ];
                }
            }

            if ($count->status !== 'pending_review') {
                throw new CycleCountReviewException('invalid_state', 'Sólo se puede aprobar un conteo pendiente de revisión.');
            }

            $lines = $this->repository->cycleCountLines($countId, $organizationId, $siteId);
            $movementIds = [];
            foreach ($lines as $line) {
                if ((float) $line->difference === 0.0) {
                    continue;
                }

                $movementIds[] = $this->repository->recordAdjustmentAndUpdateBalance(new StockMovement(
                    id: null,
                    organizationId: $organizationId,
                    siteId: $siteId,
                    productId: (int) $line->product_id,
                    movementType: 'adjustment',
                    quantity: (float) $line->difference,
                    fromLocation: (float) $line->difference < 0 ? $line->location : null,
                    toLocation: (float) $line->difference > 0 ? $line->location : null,
                    lotSerial: $line->lot_serial,
                    referenceDocument: (string) $countId,
                    referenceType: 'cycle_count_approval',
                    operatorId: $reviewerId,
                    evidence: json_encode(['cycle_count_id' => $countId, 'cycle_count_line_id' => $line->id], JSON_THROW_ON_ERROR),
                    confirmedAt: Carbon::now(),
                ));
            }

            if ($movementIds === []) {
                throw new CycleCountReviewException('invalid_input', 'El conteo no contiene diferencias aprobables.');
            }

            $now = Carbon::now();
            $this->repository->markCycleCountReviewed($countId, 'approved', $reviewerId, $now, $idempotencyKey);
            EloquentAuditLog::create([
                'organization_id' => $organizationId,
                'user_id' => $reviewerId,
                'action' => 'warehouse.cycle_count.approved',
                'subject_type' => 'cycle_count',
                'subject_id' => $countId,
                'subject_reference' => (string) $countId,
                'new_values' => json_encode([
                    'status' => 'approved',
                    'movement_ids' => $movementIds,
                    'movement_id' => $movementIds[0],
                ], JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);

            return [
                'countId' => $countId,
                'status' => 'approved',
                'movementIds' => array_map('intval', $movementIds),
                'movementId' => (int) $movementIds[0],
            ];
        });
    }
}
