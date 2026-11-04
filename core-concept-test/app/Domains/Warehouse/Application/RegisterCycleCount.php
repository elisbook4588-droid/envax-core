<?php

namespace App\Domains\Warehouse\Application;

use App\Domains\Warehouse\Domain\CycleCount;
use App\Domains\Warehouse\Domain\CycleCountLine;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;

/**
 * Caso de uso: crear un conteo cíclico y registrar sus líneas.
 *
 * Regla C-08 (03-DOMAIN-SPECIFIC-RULES.md): Conteo registra evidencia y diferencia;
 * el ajuste requiere revisión/aprobación según política. NO se edita stock_balances directamente.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: cycle_counts, cycle_count_lines (dueño: Warehouse)
 */
class RegisterCycleCount
{
    public function __construct(
        private EloquentStockRepository $repository,
    ) {}

    /**
     * Ejecutar el caso de uso.
     *
     * @param  array<string, mixed>  $input
     * @return array{success: bool, countId?: int, error?: string}
     */
    public function execute(array $input): array
    {
        try {
            $organizationId = (int) ($input['organization_id'] ?? 0);
            $siteId = (int) ($input['site_id'] ?? 0);
            $createdBy = (int) ($input['created_by'] ?? 0);
            $lines = $input['lines'] ?? [];

            if ($organizationId <= 0 || $siteId <= 0 || $createdBy <= 0) {
                return ['success' => false, 'error' => 'invalid_input', 'message' => 'organization_id, site_id y created_by son requeridos.'];
            }

            if (! is_array($lines) || count($lines) === 0) {
                return ['success' => false, 'error' => 'invalid_input', 'message' => 'Se requiere al menos una línea de conteo.'];
            }

            // Crear el conteo en estado pendiente de revisión (no ajusta saldo)
            $count = new CycleCount(
                id: null,
                organizationId: $organizationId,
                siteId: $siteId,
                status: 'pending_review',
                createdBy: $createdBy,
            );

            $countId = $this->repository->createCycleCount($count);

            // Registrar cada línea de conteo (diferencia como evidencia, no ajusta saldo)
            foreach ($lines as $lineInput) {
                $systemQuantity = (float) ($lineInput['system_quantity'] ?? 0);
                $countedQuantity = (float) ($lineInput['counted_quantity'] ?? 0);
                $difference = $countedQuantity - $systemQuantity;

                $line = new CycleCountLine(
                    id: null,
                    organizationId: $organizationId,
                    siteId: $siteId,
                    cycleCountId: $countId,
                    productId: (int) ($lineInput['product_id'] ?? 0),
                    location: (string) ($lineInput['location'] ?? ''),
                    lotSerial: $lineInput['lot_serial'] ?? null,
                    systemQuantity: $systemQuantity,
                    countedQuantity: $countedQuantity,
                    difference: $difference,
                    evidence: $lineInput['evidence'] ?? null,
                );

                $this->repository->addCycleCountLine($line);
            }

            return ['success' => true, 'countId' => $countId];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'internal_error', 'message' => $e->getMessage()];
        }
    }
}
