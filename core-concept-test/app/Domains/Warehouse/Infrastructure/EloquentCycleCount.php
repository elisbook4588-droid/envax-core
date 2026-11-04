<?php

namespace App\Domains\Warehouse\Infrastructure;

use App\Domains\Warehouse\Domain\CycleCount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `cycle_counts`.
 * Pertenece al dominio Warehouse. Conteo cíclico con revisión/aprobación.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int $organization_id
 * @property int $site_id
 * @property string $status
 * @property int $created_by
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EloquentCycleCount extends Model
{
    protected $table = 'cycle_counts';

    protected $fillable = [
        'organization_id',
        'site_id',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): CycleCount
    {
        return new CycleCount(
            id: $this->id,
            organizationId: $this->organization_id,
            siteId: $this->site_id,
            status: $this->status,
            createdBy: $this->created_by,
            reviewedBy: $this->reviewed_by,
            reviewedAt: $this->reviewed_at,
            reviewNotes: $this->review_notes,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
        );
    }

    public function lines(): HasMany
    {
        return $this->hasMany(
            EloquentCycleCountLine::class,
            'cycle_count_id',
        )->where('organization_id', $this->organization_id)
            ->where('site_id', $this->site_id);
    }
}
