<?php

namespace App\Domains\Core\Domain;

/**
 * Entidad de dominio: Organización (tenant).
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: organizations (dueño: Core)
 */
class Organization
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $legalName = null,
        public readonly ?string $taxId = null,
        public readonly string $currency = 'USD',
        public readonly string $timezone = 'America/Bogota',
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
        public readonly ?\DateTimeInterface $deletedAt = null,
    ) {}

    public function isOwnedByUser(int $userId): bool
    {
        // La propiedad de usuario se resuelve en la capa de aplicación/infraestructura
        // a través de la tabla organization_user. Este método existe para claridad semántica.
        return false;
    }
}
