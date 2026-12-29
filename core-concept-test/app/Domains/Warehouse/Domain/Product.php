<?php

namespace App\Domains\Warehouse\Domain;

/**
 * Entidad de dominio: Producto (SKU físico de WMS).
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * Regla C-04 (03-DOMAIN-SPECIFIC-RULES.md): Producto no es precio, impuesto ni costo contable.
 * Es SKU/UOM/lote/serie físico. La external_trade_item_id (GTIN) es un mapeo, no obligatorio.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: products (dueño: Warehouse)
 */
class Product
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $organizationId,
        public readonly int $siteId,
        public readonly string $sku,
        public readonly string $name,
        public readonly ?string $externalTradeItemId = null,
        public readonly string $uom = 'UN',
        public readonly bool $isActive = true,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
        public readonly ?\DateTimeInterface $deletedAt = null,
        public readonly ?string $brand = null,
        public readonly array $categories = [],
        public readonly ?float $lowStockThreshold = null,
        public readonly array $packagingUnits = [],
    ) {}
}
