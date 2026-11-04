<?php

namespace App\Domains\Core\Domain;

/**
 * Entidad de dominio: Sede / almacén dentro de una organización.
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: sites (dueño: Core)
 */
class Site
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $organizationId,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $address = null,
        public readonly string $timezone = 'America/Bogota',
        public readonly bool $isActive = true,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
        public readonly ?\DateTimeInterface $deletedAt = null,
    ) {}
}
