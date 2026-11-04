<?php

namespace App\Domains\Core\Application;

use App\Domains\Core\Domain\AuditEntry;
use App\Domains\Core\Infrastructure\EloquentAuditLog;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Servicio de auditoría de negocio.
 *
 * Registra: actor, organización, acción, entidad, antes/después, timestamp,
 * IP, user-agent y correlation id. Nunca guarda contraseñas ni secretos (regla B-04).
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: audit_logs (dueño: Core)
 * @see docs/patterns/03-DOMAIN-SPECIFIC-RULES.md §7.1 (A-03, A-09)
 */
class AuditLogger
{
    /**
     * Registrar un evento de auditoría.
     *
     * @param  array<string, mixed>  $oldValues  Valores anteriores (serializable, sin secretos)
     * @param  array<string, mixed>  $newValues  Valores nuevos (serializable, sin secretos)
     * @return int El ID del registro de auditoría creado
     */
    public function log(
        string $action,
        array $context = [],
        array $oldValues = [],
        array $newValues = [],
    ): int {
        $user = $context['user'] ?? null;
        $userId = $user instanceof User ? $user->id : ($context['user_id'] ?? null);
        $organizationId = $context['organization_id'] ?? null;

        // Resolver organización del usuario si no se proviene explícitamente
        if ($organizationId === null && $user instanceof User && $user->organization_id) {
            $organizationId = $user->organization_id;
        }

        // Sanitizar: nunca persistir contraseñas ni secretos
        $sanitizedOld = $this->sanitize($oldValues);
        $sanitizedNew = $this->sanitize($newValues);

        $auditLog = EloquentAuditLog::create([
            'organization_id' => $organizationId,
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => $context['subject_type'] ?? null,
            'subject_id' => $context['subject_id'] ?? null,
            'subject_reference' => $context['subject_reference'] ?? null,
            'old_values' => $sanitizedOld !== [] ? json_encode($sanitizedOld) : null,
            'new_values' => $sanitizedNew !== [] ? json_encode($sanitizedNew) : null,
            'ip_address' => $context['ip_address'] ?? null,
            'user_agent' => $context['user_agent'] ?? null,
            'correlation_id' => $context['correlation_id'] ?? Str::uuid()->toString(),
            'created_at' => now(),
        ]);

        return (int) $auditLog->id;
    }

    /**
     * Registrar un evento de auditoría a partir de una entidad de dominio.
     */
    public function logFromDomain(AuditEntry $entry): int
    {
        return $this->log(
            action: $entry->action,
            context: [
                'user_id' => $entry->userId,
                'organization_id' => $entry->organizationId,
                'subject_type' => $entry->subjectType,
                'subject_id' => $entry->subjectId,
                'subject_reference' => $entry->subjectReference,
                'ip_address' => $entry->ipAddress,
                'user_agent' => $entry->userAgent,
                'correlation_id' => $entry->correlationId,
            ],
            oldValues: $entry->oldValues ? json_decode($entry->oldValues, true) ?? [] : [],
            newValues: $entry->newValues ? json_decode($entry->newValues, true) ?? [] : [],
        );
    }

    /**
     * Eliminar claves sensibles antes de persistir.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        $sensitive = ['password', 'password_confirmation', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'token'];

        return array_filter($values, fn (string $key) => ! in_array(strtolower($key), $sensitive, true), ARRAY_FILTER_USE_KEY);
    }
}
