<?php

namespace App\Domains\Warehouse\Infrastructure;

use App\Domains\Warehouse\Domain\StockBalance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `stock_balances`.
 * Pertenece al dominio Warehouse. No se edita directamente; se modifica vía movimientos confirmados.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int $organization_id
 * @property int $site_id
 * @property int $product_id
 * @property string $location
 * @property string|null $lot_serial
 * @property float $quantity_on_hand
 * @property float $quantity_reserved
 * @property float $quantity_blocked
 * @property float $quantity_in_quarantine
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EloquentStockBalance extends Model
{
    protected $table = 'stock_balances';

    protected $fillable = [
        'organization_id',
        'site_id',
        'product_id',
        'location',
        'lot_serial',
        'quantity_on_hand',
        'quantity_reserved',
        'quantity_available',
        'quantity_blocked',
        'quantity_in_quarantine',
    ];

    protected $casts = [
        'quantity_on_hand' => 'decimal:4',
        'quantity_reserved' => 'decimal:4',
        'quantity_available' => 'decimal:4',
        'quantity_blocked' => 'decimal:4',
        'quantity_in_quarantine' => 'decimal:4',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): StockBalance
    {
        return new StockBalance(
            id: $this->id,
            organizationId: $this->organization_id,
            siteId: $this->site_id,
            productId: $this->product_id,
            location: $this->location,
            lotSerial: $this->lot_serial,
            quantityOnHand: (float) $this->quantity_on_hand,
            quantityReserved: (float) $this->quantity_reserved,
            quantityBlocked: (float) $this->quantity_blocked,
            quantityInQuarantine: (float) $this->quantity_in_quarantine,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
        );
    }
}
