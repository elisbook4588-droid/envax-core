<?php

namespace App\Domains\Warehouse\Application;

use App\Domains\Warehouse\Domain\Exceptions\ProductNotFoundException;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;

/**
 * Caso de uso: consultar el saldo de stock disponible para un producto en una ubicación.
 *
 * @see docs/architecture/DATA-MODEL.md — Tabla: stock_balances (dueño: Warehouse)
 */
class GetStockBalance
{
    public function __construct(
        private EloquentStockRepository $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{success: bool, balance?: array, error?: string}
     *
     * @throws ProductNotFoundException
     */
    public function execute(array $input): array
    {
        try {
            $organizationId = (int) ($input['organization_id'] ?? 0);
            $siteId = (int) ($input['site_id'] ?? 0);
            $productId = (int) ($input['product_id'] ?? 0);
            $location = (string) ($input['location'] ?? 'DEFAULT');
            $lotSerial = $input['lot_serial'] ?? null;

            if ($organizationId <= 0 || $siteId <= 0 || $productId <= 0) {
                return ['success' => false, 'error' => 'invalid_input', 'message' => 'organization_id, site_id y product_id son requeridos.'];
            }

            // Validar que el producto exista
            $this->repository->findProduct($organizationId, $siteId, $productId);

            $balance = $this->repository->getOrCreateStockBalance(
                $organizationId,
                $siteId,
                $productId,
                $location,
                $lotSerial,
            );

            return [
                'success' => true,
                'balance' => [
                    'product_id' => $balance->productId,
                    'location' => $balance->location,
                    'lot_serial' => $balance->lotSerial,
                    'quantity_on_hand' => $balance->quantityOnHand,
                    'quantity_reserved' => $balance->quantityReserved,
                    'quantity_blocked' => $balance->quantityBlocked,
                    'quantity_in_quarantine' => $balance->quantityInQuarantine,
                    'available' => $balance->available(),
                ],
            ];
        } catch (ProductNotFoundException $e) {
            return ['success' => false, 'error' => 'product_not_found', 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'internal_error', 'message' => $e->getMessage()];
        }
    }
}
