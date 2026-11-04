<?php

namespace App\Domains\Core\Domain;

/**
 * Entidad de dominio: Rol dentro de una organización.
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: roles (dueño: Core)
 */
class Role
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $organizationId,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $description = null,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
        public readonly ?\DateTimeInterface $deletedAt = null,
    ) {}
}
