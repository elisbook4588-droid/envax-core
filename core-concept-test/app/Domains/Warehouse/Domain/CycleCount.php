<?php

namespace App\Domains\Warehouse\Domain;

/**
 * Entidad de dominio: Conteo cíclico.
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * Regla C-08: Conteo registra evidencia y diferencia; ajuste requiere revisión/aprobación.
 * No se edita el saldo directamente.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: cycle_counts (dueño: Warehouse)
 */
class CycleCount
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $organizationId,
        public readonly int $siteId,
        public readonly string $status, // pending_review, recount_requested, approved, rejected
        public readonly int $createdBy,
        public readonly string $deviceId = '',
        public readonly string $idempotencyKey = '',
        public readonly ?string $idempotencyFingerprint = null,
        public readonly ?int $reviewedBy = null,
        public readonly ?\DateTimeInterface $reviewedAt = null,
        public readonly ?string $reviewNotes = null,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
    ) {}
}
