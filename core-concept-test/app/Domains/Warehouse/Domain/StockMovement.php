<?php

namespace App\Domains\Warehouse\Domain;

/**
 * Entidad de dominio: Movimiento de inventario confirmado.
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * Regla C-06: solo confirmación física válida modifica el saldo.
 * Cada movimiento explica origen, destino, producto/UOM, cantidad, lote/serie, operador, dispositivo, timestamp y documento fuente.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: stock_movements (dueño: Warehouse)
 */
class StockMovement
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $organizationId,
        public readonly int $siteId,
        public readonly int $productId,
        public readonly string $movementType, // receipt, issue, transfer, adjustment, count
        public readonly float $quantity, // signed: + entrada, - salida
        public readonly ?string $fromLocation,
        public readonly ?string $toLocation,
        public readonly ?string $lotSerial,
        public readonly ?string $referenceDocument,
        public readonly ?string $referenceType,
        public readonly int $operatorId,
        public readonly ?string $evidence,
        public readonly \DateTimeInterface $confirmedAt,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
    ) {}
}
