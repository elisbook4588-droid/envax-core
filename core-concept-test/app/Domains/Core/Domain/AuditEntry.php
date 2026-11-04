<?php

namespace App\Domains\Core\Domain;

/**
 * Value object: entrada de auditoría.
 * Clase pura de PHP sin dependencia de Laravel/Eloquent.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: audit_logs (dueño: Core)
 */
class AuditEntry
{
    public function __construct(
        public readonly ?int $organizationId,
        public readonly ?int $userId,
        public readonly string $action,
        public readonly ?string $subjectType = null,
        public readonly ?int $subjectId = null,
        public readonly ?string $subjectReference = null,
        public readonly ?string $oldValues = null,
        public readonly ?string $newValues = null,
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $correlationId = null,
        public readonly ?\DateTimeInterface $createdAt = null,
    ) {}
}
