<?php

namespace App\Domains\Warehouse\Infrastructure;

use App\Domains\Warehouse\Domain\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `stock_movements`.
 * Pertenece al dominio Warehouse. Movimiento confirmado de inventario.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int $organization_id
 * @property int $site_id
 * @property int $product_id
 * @property string $movement_type
 * @property float $quantity
 * @property string|null $from_location
 * @property string|null $to_location
 * @property string|null $lot_serial
 * @property string|null $reference_document
 * @property string|null $reference_type
 * @property int $operator_id
 * @property string|null $evidence
 * @property Carbon $confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EloquentStockMovement extends Model
{
    protected $table = 'stock_movements';

    protected $fillable = [
        'organization_id',
        'site_id',
        'product_id',
        'movement_type',
        'quantity',
        'from_location',
        'to_location',
        'lot_serial',
        'reference_document',
        'reference_type',
        'operator_id',
        'evidence',
        'confirmed_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'confirmed_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): StockMovement
    {
        return new StockMovement(
            id: $this->id,
            organizationId: $this->organization_id,
            siteId: $this->site_id,
            productId: $this->product_id,
            movementType: $this->movement_type,
            quantity: (float) $this->quantity,
            fromLocation: $this->from_location,
            toLocation: $this->to_location,
            lotSerial: $this->lot_serial,
            referenceDocument: $this->reference_document,
            referenceType: $this->reference_type,
            operatorId: $this->operator_id,
            evidence: $this->evidence,
            confirmedAt: $this->confirmed_at,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
        );
    }
}
