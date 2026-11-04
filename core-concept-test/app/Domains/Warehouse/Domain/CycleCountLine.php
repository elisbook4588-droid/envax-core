<?php

namespace App\Domains\Warehouse\Domain;

/**
 * Entidad de dominio: Línea de conteo cíclico.
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * Regla C-08: La diferencia es evidencia, no ajusta stock_balances automáticamente.
 * El ajuste requiere revisión y aprobación según política.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: cycle_count_lines (dueño: Warehouse)
 */
class CycleCountLine
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $organizationId,
        public readonly int $siteId,
        public readonly int $cycleCountId,
        public readonly int $productId,
        public readonly string $location,
        public readonly ?string $lotSerial = null,
        public readonly float $systemQuantity = 0.0,
        public readonly float $countedQuantity = 0.0,
        public readonly float $difference = 0.0, // evidencia, no ajusta saldo automáticamente
        public readonly ?string $evidence = null,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
    ) {}
}
