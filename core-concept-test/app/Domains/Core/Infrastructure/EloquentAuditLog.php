<?php

namespace App\Domains\Core\Infrastructure;

use App\Domains\Core\Domain\AuditEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `audit_logs`.
 * Pertenece al dominio Core. Registra actor, organización, acción, entidad, antes/después.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $subject_reference
 * @property string|null $old_values
 * @property string|null $new_values
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $correlation_id
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
class EloquentAuditLog extends Model
{
    protected $table = 'audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_reference',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'correlation_id',
        'created_at',
    ];

    protected $casts = [
        'organization_id' => 'integer',
        'user_id' => 'integer',
        'subject_id' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): AuditEntry
    {
        return new AuditEntry(
            organizationId: $this->organization_id,
            userId: $this->user_id,
            action: $this->action,
            subjectType: $this->subject_type,
            subjectId: $this->subject_id,
            subjectReference: $this->subject_reference,
            oldValues: $this->old_values,
            newValues: $this->new_values,
            ipAddress: $this->ip_address,
            userAgent: $this->user_agent,
            correlationId: $this->correlation_id,
            createdAt: $this->created_at,
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
