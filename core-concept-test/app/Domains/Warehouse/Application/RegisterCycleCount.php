<?php

namespace App\Domains\Warehouse\Application;

use App\Domains\Warehouse\Domain\CycleCount;
use App\Domains\Warehouse\Domain\CycleCountLine;
use App\Domains\Warehouse\Domain\Exceptions\ProductNotFoundException;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;
use Illuminate\Support\Facades\DB;

/** Registra evidencia de conteo sin modificar el saldo de inventario. */
class RegisterCycleCount
{
    public function __construct(private EloquentStockRepository $repository) {}

    /** @return array{success: bool, countId?: int, error?: string, message?: string} */
    public function execute(array $input): array
    {
        $organizationId = (int) ($input['organization_id'] ?? 0);
        $siteId = (int) ($input['site_id'] ?? 0);
        $createdBy = (int) ($input['created_by'] ?? 0);
        $deviceId = (string) ($input['device_id'] ?? '');
        $idempotencyKey = (string) ($input['idempotency_key'] ?? '');
        $lines = $input['lines'] ?? [];

        if ($organizationId <= 0 || $siteId <= 0 || $createdBy <= 0 || $deviceId === '' || $idempotencyKey === '') {
            return ['success' => false, 'error' => 'invalid_input', 'message' => 'El contexto y la idempotencia son requeridos.'];
        }

        if (! is_array($lines) || count($lines) === 0) {
            return ['success' => false, 'error' => 'invalid_input', 'message' => 'Se requiere al menos una línea de conteo.'];
        }

        $idempotencyFingerprint = $this->fingerprint($organizationId, $siteId, $deviceId, $lines);

        try {
            $countId = DB::transaction(function () use ($organizationId, $siteId, $createdBy, $deviceId, $idempotencyKey, $idempotencyFingerprint, $lines): int {
                $existing = $this->repository->findCycleCountByIdempotency($createdBy, $deviceId, $idempotencyKey);
                if ($existing) {
                    if ($existing->idempotency_fingerprint !== $idempotencyFingerprint) {
                        throw new IdempotencyConflictException;
                    }

                    return (int) $existing->id;
                }

                $countId = $this->repository->createCycleCount(new CycleCount(
                    id: null,
                    organizationId: $organizationId,
                    siteId: $siteId,
                    status: 'pending_review',
                    createdBy: $createdBy,
                    deviceId: $deviceId,
                    idempotencyKey: $idempotencyKey,
                    idempotencyFingerprint: $idempotencyFingerprint,
                ));

                foreach ($lines as $lineInput) {
                    $productId = (int) ($lineInput['product_id'] ?? 0);
                    $location = (string) ($lineInput['location'] ?? '');
                    $lotSerial = $lineInput['lot_serial'] ?? null;
                    $this->repository->findProduct($organizationId, $siteId, $productId);

                    $systemQuantity = $this->repository->getQuantitySnapshot(
                        $organizationId,
                        $siteId,
                        $productId,
                        $location,
                        $lotSerial,
                    );
                    $countedQuantity = (float) $lineInput['counted_quantity'];

                    $this->repository->addCycleCountLine(new CycleCountLine(
                        id: null,
                        organizationId: $organizationId,
                        siteId: $siteId,
                        cycleCountId: $countId,
                        productId: $productId,
                        location: $location,
                        lotSerial: $lotSerial,
                        systemQuantity: $systemQuantity,
                        countedQuantity: $countedQuantity,
                        difference: $countedQuantity - $systemQuantity,
                        evidence: $lineInput['evidence'] ?? null,
                    ));
                }

                return $countId;
            });

            return ['success' => true, 'countId' => $countId];
        } catch (ProductNotFoundException $e) {
            return ['success' => false, 'error' => 'product_not_found', 'message' => $e->getMessage()];
        } catch (IdempotencyConflictException) {
            return ['success' => false, 'error' => 'idempotency_conflict', 'message' => 'La clave de idempotencia ya fue utilizada con otro payload.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'internal_error', 'message' => 'No se pudo registrar el conteo.'];
        }
    }

    /**
     * Genera una huella estable del contrato que identifica el intento lógico.
     * El orden de las líneas no cambia la operación; los campos no confiables del
     * cliente (system_quantity) quedan fuera deliberadamente.
     */
    private function fingerprint(int $organizationId, int $siteId, string $deviceId, array $lines): string
    {
        $normalizedLines = array_map(static function (array $line): array {
            return [
                'product_id' => (int) ($line['product_id'] ?? 0),
                'location' => (string) ($line['location'] ?? ''),
                'lot_serial' => $line['lot_serial'] ?? null,
                'counted_quantity' => number_format((float) ($line['counted_quantity'] ?? 0), 4, '.', ''),
                'evidence' => $line['evidence'] ?? null,
            ];
        }, $lines);

        usort($normalizedLines, static fn (array $left, array $right): int => strcmp(
            json_encode($left, JSON_THROW_ON_ERROR),
            json_encode($right, JSON_THROW_ON_ERROR),
        ));

        return hash('sha256', json_encode([
            'organization_id' => $organizationId,
            'site_id' => $siteId,
            'device_id' => $deviceId,
            'lines' => $normalizedLines,
        ], JSON_THROW_ON_ERROR));
    }
}
