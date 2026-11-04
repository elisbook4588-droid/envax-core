<?php

namespace App\Domains\Warehouse\Infrastructure;

use App\Domains\Warehouse\Domain\CycleCountLine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `cycle_count_lines`.
 * Pertenece al dominio Warehouse. Diferencia es evidencia, no ajusta saldo automáticamente.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int $organization_id
 * @property int $site_id
 * @property int $cycle_count_id
 * @property int $product_id
 * @property string $location
 * @property string|null $lot_serial
 * @property float $system_quantity
 * @property float $counted_quantity
 * @property float $difference
 * @property string|null $evidence
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EloquentCycleCountLine extends Model
{
    protected $table = 'cycle_count_lines';

    protected $fillable = [
        'organization_id',
        'site_id',
        'cycle_count_id',
        'product_id',
        'location',
        'lot_serial',
        'system_quantity',
        'counted_quantity',
        'difference',
        'evidence',
    ];

    protected $casts = [
        'system_quantity' => 'decimal:4',
        'counted_quantity' => 'decimal:4',
        'difference' => 'decimal:4',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): CycleCountLine
    {
        return new CycleCountLine(
            id: $this->id,
            organizationId: $this->organization_id,
            siteId: $this->site_id,
            cycleCountId: $this->cycle_count_id,
            productId: $this->product_id,
            location: $this->location,
            lotSerial: $this->lot_serial,
            systemQuantity: (float) $this->system_quantity,
            countedQuantity: (float) $this->counted_quantity,
            difference: (float) $this->difference,
            evidence: $this->evidence,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
        );
    }
}
