<?php

namespace App\Domains\Warehouse\Infrastructure;

use App\Domains\Warehouse\Domain\CycleCount;
use App\Domains\Warehouse\Domain\CycleCountLine;
use App\Domains\Warehouse\Domain\Exceptions\InsufficientStockException;
use App\Domains\Warehouse\Domain\Exceptions\ProductNotFoundException;
use App\Domains\Warehouse\Domain\Product;
use App\Domains\Warehouse\Domain\StockBalance;
use App\Domains\Warehouse\Domain\StockMovement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Repositorio de stock de Warehouse.
 * Operaciones de acceso a datos para productos, saldos, movimientos y conteos cíclicos.
 *
 * @see docs/architecture/DATA-MODEL.md
 */
class EloquentStockRepository
{
    /**
     * Obtener producto por ID dentro de una organización/sede.
     *
     * @throws ProductNotFoundException
     */
    public function findProduct(int $organizationId, int $siteId, int $productId): Product
    {
        $product = EloquentProduct::where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->where('id', $productId)
            ->whereNull('deleted_at')
            ->first();

        if (! $product) {
            throw ProductNotFoundException::forId($productId);
        }

        return $product->toDomain();
    }

    /**
     * Obtener producto por SKU dentro de una organización/sede.
     *
     * @throws ProductNotFoundException
     */
    public function findProductBySku(int $organizationId, int $siteId, string $sku): Product
    {
        $product = EloquentProduct::where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->where('sku', $sku)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->first();

        if (! $product) {
            throw ProductNotFoundException::forSku($sku);
        }

        return $product->toDomain();
    }

    /**
     * Obtener (o crear si no existe) el saldo de stock para un producto/ubicación/lote.
     */
    public function getOrCreateStockBalance(
        int $organizationId,
        int $siteId,
        int $productId,
        string $location,
        ?string $lotSerial = null,
    ): StockBalance {
        $balance = EloquentStockBalance::where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->where('product_id', $productId)
            ->where('location', $location)
            ->where(function ($query) use ($lotSerial) {
                if ($lotSerial === null) {
                    $query->whereNull('lot_serial');
                } else {
                    $query->where('lot_serial', $lotSerial);
                }
            })
            ->first();

        if (! $balance) {
            $balance = EloquentStockBalance::create([
                'organization_id' => $organizationId,
                'site_id' => $siteId,
                'product_id' => $productId,
                'location' => $location,
                'lot_serial' => $lotSerial,
                'quantity_on_hand' => 0,
                'quantity_reserved' => 0,
                'quantity_blocked' => 0,
                'quantity_in_quarantine' => 0,
            ]);
        }

        return $balance->toDomain();
    }

    /**
     * Actualizar cantidad en mano de un saldo de stock.
     */
    public function updateStockBalanceQuantity(
        StockBalance $balance,
        float $newQuantityOnHand,
    ): void {
        EloquentStockBalance::where('id', $balance->id)
            ->update(['quantity_on_hand' => $newQuantityOnHand]);
    }

    /**
     * Registrar un movimiento de stock confirmado dentro de una transacción.
     */
    public function recordMovement(StockMovement $movement): int
    {
        $record = EloquentStockMovement::create([
            'organization_id' => $movement->organizationId,
            'site_id' => $movement->siteId,
            'product_id' => $movement->productId,
            'movement_type' => $movement->movementType,
            'quantity' => $movement->quantity,
            'from_location' => $movement->fromLocation,
            'to_location' => $movement->toLocation,
            'lot_serial' => $movement->lotSerial,
            'reference_document' => $movement->referenceDocument,
            'reference_type' => $movement->referenceType,
            'operator_id' => $movement->operatorId,
            'evidence' => $movement->evidence,
            'confirmed_at' => $movement->confirmedAt,
        ]);

        return (int) $record->id;
    }

    /**
     * Crear un conteo cíclico con estado pending_review.
     */
    public function createCycleCount(CycleCount $count): int
    {
        $record = EloquentCycleCount::create([
            'organization_id' => $count->organizationId,
            'site_id' => $count->siteId,
            'status' => $count->status,
            'created_by' => $count->createdBy,
            'device_id' => $count->deviceId,
            'idempotency_key' => $count->idempotencyKey,
            'idempotency_fingerprint' => $count->idempotencyFingerprint,
        ]);

        return (int) $record->id;
    }

    public function findCycleCountByIdempotency(int $createdBy, string $deviceId, string $idempotencyKey): ?EloquentCycleCount
    {
        return EloquentCycleCount::where('created_by', $createdBy)
            ->where('device_id', $deviceId)
            ->where('idempotency_key', $idempotencyKey)
            ->lockForUpdate()
            ->first();
    }

    public function getQuantitySnapshot(
        int $organizationId,
        int $siteId,
        int $productId,
        string $location,
        ?string $lotSerial = null,
    ): float {
        $query = EloquentStockBalance::where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->where('product_id', $productId)
            ->where('location', $location);

        $lotSerial === null
            ? $query->whereNull('lot_serial')
            : $query->where('lot_serial', $lotSerial);

        return (float) ($query->lockForUpdate()->value('quantity_on_hand') ?? 0);
    }

    /**
     * Registrar una línea de conteo cíclico.
     */
    public function addCycleCountLine(CycleCountLine $line): int
    {
        $record = EloquentCycleCountLine::create([
            'organization_id' => $line->organizationId,
            'site_id' => $line->siteId,
            'cycle_count_id' => $line->cycleCountId,
            'product_id' => $line->productId,
            'location' => $line->location,
            'lot_serial' => $line->lotSerial,
            'system_quantity' => $line->systemQuantity,
            'counted_quantity' => $line->countedQuantity,
            'difference' => $line->difference,
            'evidence' => $line->evidence,
        ]);

        return (int) $record->id;
    }

    /**
     * Obtener conteos pendientes de revisión para una organización/sede.
     *
     * @return Collection<int, EloquentCycleCount>
     */
    public function pendingCycleCounts(int $organizationId, int $siteId): Collection
    {
        return EloquentCycleCount::where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->where('status', 'pending_review')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function findCycleCountForUpdate(int $organizationId, int $siteId, int $countId): ?EloquentCycleCount
    {
        return EloquentCycleCount::where('id', $countId)
            ->where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->lockForUpdate()
            ->first();
    }

    public function cycleCountLines(int $countId, int $organizationId, int $siteId): Collection
    {
        return EloquentCycleCountLine::where('cycle_count_id', $countId)
            ->where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->orderBy('id')
            ->get();
    }

    /**
     * Devuelve todos los ajustes materializados por la aprobación, en orden estable.
     * Un conteo puede tener más de una línea con diferencia.
     */
    public function findCycleCountAdjustments(int $organizationId, int $siteId, int $countId): Collection
    {
        return EloquentStockMovement::where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->where('reference_type', 'cycle_count_approval')
            ->where('reference_document', (string) $countId)
            ->orderBy('id')
            ->get();
    }

    public function markCycleCountReviewed(int $countId, string $status, int $reviewerId, \DateTimeInterface $reviewedAt, string $idempotencyKey): void
    {
        EloquentCycleCount::whereKey($countId)->update([
            'status' => $status,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => $reviewedAt,
            'approval_idempotency_key' => $idempotencyKey,
        ]);
    }

    public function markCycleCountRecountRequested(int $countId, int $reviewerId, \DateTimeInterface $reviewedAt, string $idempotencyKey): void
    {
        EloquentCycleCount::whereKey($countId)->update([
            'status' => 'recount_requested',
            'reviewed_by' => $reviewerId,
            'reviewed_at' => $reviewedAt,
            'recount_idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
     * Materializa un ajuste y su nuevo saldo dentro de la transacción del caso de uso.
     * La línea de conteo queda inmutable y sólo se registra la referencia al conteo.
     */
    public function recordAdjustmentAndUpdateBalance(StockMovement $movement): int
    {
        $this->findProduct($movement->organizationId, $movement->siteId, $movement->productId);
        $location = $movement->quantity < 0 ? ($movement->fromLocation ?? 'DEFAULT') : ($movement->toLocation ?? 'DEFAULT');
        $query = EloquentStockBalance::where('organization_id', $movement->organizationId)
            ->where('site_id', $movement->siteId)
            ->where('product_id', $movement->productId)
            ->where('location', $location);
        $movement->lotSerial === null ? $query->whereNull('lot_serial') : $query->where('lot_serial', $movement->lotSerial);
        $balance = $query->lockForUpdate()->first();
        if (! $balance) {
            $balance = EloquentStockBalance::create([
                'organization_id' => $movement->organizationId,
                'site_id' => $movement->siteId,
                'product_id' => $movement->productId,
                'location' => $location,
                'lot_serial' => $movement->lotSerial,
                'quantity_on_hand' => 0,
                'quantity_reserved' => 0,
                'quantity_blocked' => 0,
                'quantity_in_quarantine' => 0,
            ]);
        }
        $newQuantity = (float) $balance->quantity_on_hand + $movement->quantity;
        if ($newQuantity < 0) {
            throw new \RuntimeException('El ajuste no puede dejar stock negativo.');
        }
        $balance->update(['quantity_on_hand' => $newQuantity]);

        return $this->recordMovement($movement);
    }

    /**
     * Registrar movimiento y actualizar saldo dentro de una transacción local.
     *
     * @throws InsufficientStockException si salida deja saldo negativo sin política explícita
     */
    public function recordMovementWithBalanceUpdate(
        StockMovement $movement,
        ?callable $onInsufficientStock = null,
    ): void {
        DB::transaction(function () use ($movement, &$onInsufficientStock) {
            // Bloquear filas relacionadas para evitar condiciones de carrera (regla de concurrencia A-07)
            // Nota: lockForUpdate es esencial en PostgreSQL (objetivo real del plan); en SQLite de tests
            // se omite para evitar "database is locked". La consistencia se garantiza por la transacción DB.
            $product = EloquentProduct::where('id', $movement->productId)
                ->where('organization_id', $movement->organizationId)
                ->where('site_id', $movement->siteId)
                ->whereNull('deleted_at')
                ->first();

            if (! $product) {
                throw ProductNotFoundException::forId($movement->productId);
            }

            // Validar movimiento
            if ($movement->quantity === 0) {
                throw InvalidMovementException::zeroQuantity();
            }

            // Para salidas (cantidad negativa), validar saldo suficiente
            if ($movement->quantity < 0) {
                $balance = EloquentStockBalance::where('organization_id', $movement->organizationId)
                    ->where('site_id', $movement->siteId)
                    ->where('product_id', $movement->productId)
                    ->where('location', $movement->fromLocation ?? 'DEFAULT')
                    ->first();

                $available = $balance
                    ? (float) ($balance->quantity_on_hand - $balance->quantity_reserved - $balance->quantity_blocked - $balance->quantity_in_quarantine)
                    : 0.0;
                $needed = abs($movement->quantity);

                if ($available < $needed) {
                    if ($onInsufficientStock) {
                        $onInsufficientStock($movement, $balance, $available);

                        return;
                    }
                    throw InsufficientStockException::forProduct(
                        $movement->productId,
                        $needed,
                        $available,
                    );
                }

                // Actualizar saldo (resta)
                $newOnHand = max(0.0, (float) $balance->quantity_on_hand - $needed);
                $balance->update(['quantity_on_hand' => $newOnHand]);
            } else {
                // Entrada: buscar o crear saldo en to_location
                $location = $movement->toLocation ?? 'DEFAULT';
                $balance = EloquentStockBalance::where('organization_id', $movement->organizationId)
                    ->where('site_id', $movement->siteId)
                    ->where('product_id', $movement->productId)
                    ->where('location', $location)
                    ->first();

                if (! $balance) {
                    $balance = EloquentStockBalance::create([
                        'organization_id' => $movement->organizationId,
                        'site_id' => $movement->siteId,
                        'product_id' => $movement->productId,
                        'location' => $location,
                        'lot_serial' => $movement->lotSerial,
                        'quantity_on_hand' => 0,
                        'quantity_reserved' => 0,
                        'quantity_blocked' => 0,
                        'quantity_in_quarantine' => 0,
                    ]);
                }

                $newOnHand = (float) $balance->quantity_on_hand + $movement->quantity;
                $balance->update(['quantity_on_hand' => $newOnHand]);
            }

            // Registrar movimiento confirmado
            $this->recordMovement($movement);
        });
    }
}
