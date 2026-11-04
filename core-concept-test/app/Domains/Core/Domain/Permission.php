<?php

namespace App\Domains\Core\Domain;

/**
 * Entidad de dominio: Permiso por operación (no por pantalla).
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: permissions (dueño: Core)
 */
class Permission
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $description = null,
        public readonly string $module = 'core',
        public readonly string $action = 'view',
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
        public readonly ?\DateTimeInterface $deletedAt = null,
    ) {}
}
