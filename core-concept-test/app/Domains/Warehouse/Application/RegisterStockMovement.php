<?php

namespace App\Domains\Warehouse\Application;

use App\Domains\Warehouse\Domain\Exceptions\InsufficientStockException;
use App\Domains\Warehouse\Domain\Exceptions\InvalidMovementException;
use App\Domains\Warehouse\Domain\Exceptions\ProductNotFoundException;
use App\Domains\Warehouse\Domain\StockMovement;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;
use Illuminate\Support\Carbon;

/**
 * Caso de uso: registrar un movimiento de stock confirmado (entrada o salida).
 * Transacción local: valida producto, valida saldo, registra movimiento y actualiza saldo atómicamente.
 *
 * Regla C-06 (03-DOMAIN-SPECIFIC-RULES.md): solo una confirmación física válida modifica el saldo.
 * Una reserva, tarea o demanda no es stock confirmado.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: stock_movements, stock_balances (dueño: Warehouse)
 */
class RegisterStockMovement
{
    public function __construct(
        private EloquentStockRepository $repository,
    ) {}

    /**
     * Ejecutar el caso de uso.
     *
     * @param  array<string, mixed>  $input
     * @return array{success: bool, movementId?: int, error?: string}
     */
    public function execute(array $input): array
    {
        try {
            $movement = $this->buildMovementFromInput($input);

            $this->repository->recordMovementWithBalanceUpdate(
                $movement,
                onInsufficientStock: function (StockMovement $m, $balance, float $available) {
                    throw InsufficientStockException::forProduct(
                        $m->productId,
                        abs($m->quantity),
                        $available,
                    );
                },
            );

            return [
                'success' => true,
                'movementId' => null, // El ID se asigna dentro del repositorio; se puede devolver si es necesario
            ];
        } catch (ProductNotFoundException $e) {
            return ['success' => false, 'error' => 'product_not_found', 'message' => $e->getMessage()];
        } catch (InsufficientStockException $e) {
            return ['success' => false, 'error' => 'insufficient_stock', 'message' => $e->getMessage()];
        } catch (InvalidMovementException $e) {
            return ['success' => false, 'error' => 'invalid_movement', 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'internal_error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Construir una entidad StockMovement desde la entrada del caso de uso.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ProductNotFoundException
     * @throws InvalidMovementException
     */
    private function buildMovementFromInput(array $input): StockMovement
    {
        $productId = (int) ($input['product_id'] ?? 0);
        $organizationId = (int) ($input['organization_id'] ?? 0);
        $siteId = (int) ($input['site_id'] ?? 0);
        $movementType = (string) ($input['movement_type'] ?? '');
        $quantity = (float) ($input['quantity'] ?? 0);
        $operatorId = (int) ($input['operator_id'] ?? 0);

        if ($productId <= 0 || $organizationId <= 0 || $siteId <= 0) {
            throw InvalidMovementException::zeroQuantity();
        }

        if (! in_array($movementType, ['receipt', 'issue', 'transfer', 'adjustment', 'count'], true)) {
            throw InvalidMovementException::zeroQuantity();
        }

        if ($quantity === 0.0) {
            throw InvalidMovementException::zeroQuantity();
        }

        // Para salidas (issue/transfer), la cantidad debe ser negativa o se interpreta como negativa
        if (in_array($movementType, ['issue', 'transfer'], true) && $quantity > 0) {
            $quantity = -$quantity;
        }

        return new StockMovement(
            id: null,
            organizationId: $organizationId,
            siteId: $siteId,
            productId: $productId,
            movementType: $movementType,
            quantity: $quantity,
            fromLocation: $input['from_location'] ?? null,
            toLocation: $input['to_location'] ?? null,
            lotSerial: $input['lot_serial'] ?? null,
            referenceDocument: $input['reference_document'] ?? null,
            referenceType: $input['reference_type'] ?? null,
            operatorId: $operatorId,
            evidence: $input['evidence'] ?? null,
            confirmedAt: isset($input['confirmed_at']) ? Carbon::parse((string) $input['confirmed_at']) : Carbon::now(),
        );
    }
}
