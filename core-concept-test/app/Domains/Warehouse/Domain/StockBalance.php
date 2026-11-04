<?php

namespace App\Domains\Warehouse\Domain;

/**
 * Entidad de dominio: Saldo de stock por producto/ubicación/lote.
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * Invariante C-06 (03-DOMAIN-SPECIFIC-RULES.md):
 * - Solo una confirmación física válida modifica el saldo.
 * - No se permite saldo negativo sin política explícita.
 * - Saldo físico = cantidad_on_hand - reservada - bloqueada - cuarentena (disponible derivada).
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: stock_balances (dueño: Warehouse)
 */
class StockBalance
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $organizationId,
        public readonly int $siteId,
        public readonly int $productId,
        public readonly string $location,
        public readonly ?string $lotSerial = null,
        public readonly float $quantityOnHand = 0.0,
        public readonly float $quantityReserved = 0.0,
        public readonly float $quantityBlocked = 0.0,
        public readonly float $quantityInQuarantine = 0.0,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
    ) {}

    /**
     * Cantidad disponible para despacho (no reservada, no bloqueada, no en cuarentena).
     */
    public function available(): float
    {
        return $this->quantityOnHand
            - $this->quantityReserved
            - $this->quantityBlocked
            - $this->quantityInQuarantine;
    }
}
