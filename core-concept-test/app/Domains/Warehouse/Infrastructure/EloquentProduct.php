<?php

namespace App\Domains\Warehouse\Infrastructure;

use App\Domains\Warehouse\Domain\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `products`.
 * Pertenece al dominio Warehouse. Es SKU físico, no precio ni costo contable.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int $organization_id
 * @property int $site_id
 * @property string $sku
 * @property string $name
 * @property string|null $external_trade_item_id
 * @property string $uom
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, EloquentStockBalance> $stockBalances
 */
class EloquentProduct extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $fillable = [
        'organization_id',
        'site_id',
        'sku',
        'name',
        'external_trade_item_id',
        'uom',
        'is_active',
        'brand',
        'categories',
        'low_stock_threshold',
        'packaging_units',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'categories' => 'array',
        'low_stock_threshold' => 'decimal:4',
        'packaging_units' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): Product
    {
        return new Product(
            id: $this->id,
            organizationId: $this->organization_id,
            siteId: $this->site_id,
            sku: $this->sku,
            name: $this->name,
            externalTradeItemId: $this->external_trade_item_id,
            uom: $this->uom,
            isActive: $this->is_active,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
            deletedAt: $this->deleted_at,
            brand: $this->brand,
            categories: $this->categories ?? [],
            lowStockThreshold: $this->low_stock_threshold === null ? null : (float) $this->low_stock_threshold,
            packagingUnits: $this->packaging_units ?? [],
        );
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(
            EloquentStockBalance::class,
            'product_id',
        )->where('organization_id', $this->organization_id)
            ->where('site_id', $this->site_id);
    }
}
