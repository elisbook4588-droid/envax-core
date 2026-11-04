<?php

namespace App\Http\Controllers\Warehouse;

use App\Domains\Warehouse\Application\GetStockBalance;
use App\Domains\Warehouse\Domain\Exceptions\ProductNotFoundBySkuException;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controlador de productos de Warehouse.
 *
 * Rutas:
 *   POST /api/v1/warehouse/products
 *   GET  /api/v1/warehouse/products/{sku}
 *
 * Regla C-04: Producto es SKU físico de WMS, no precio ni costo contable.
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 */
class ProductController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|integer|min:1',
            'site_id' => 'required|integer|min:1',
            'sku' => 'required|string|max:100',
            'name' => 'required|string|max:255',
            'external_trade_item_id' => 'nullable|string|max:100',
            'uom' => 'nullable|string|max:10',
        ]);

        // Evitar SKU duplicado dentro de la organización/sede
        $exists = EloquentProduct::where('organization_id', $validated['organization_id'])
            ->where('site_id', $validated['site_id'])
            ->where('sku', $validated['sku'])
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return response()->json([
                'error' => 'duplicate_sku',
                'message' => 'Ya existe un producto con ese SKU en esta organización/sede.',
            ], 409);
        }

        $product = EloquentProduct::create([
            'organization_id' => $validated['organization_id'],
            'site_id' => $validated['site_id'],
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'external_trade_item_id' => $validated['external_trade_item_id'] ?? null,
            'uom' => $validated['uom'] ?? 'UN',
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'uom' => $product->uom,
            ],
        ], 201);
    }

    public function show(string $sku, Request $request, EloquentStockRepository $repository): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|integer|min:1',
            'site_id' => 'required|integer|min:1',
        ]);

        try {
            $product = $repository->findProductBySku(
                $validated['organization_id'],
                $validated['site_id'],
                $sku,
            );

            return response()->json([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'uom' => $product->uom,
                    'is_active' => $product->isActive,
                ],
            ]);
        } catch (ProductNotFoundBySkuException $e) {
            return response()->json([
                'error' => 'product_not_found',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function balance(int $product, Request $request, GetStockBalance $useCase): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|integer|min:1',
            'site_id' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'lot_serial' => 'nullable|string',
        ]);

        $result = $useCase->execute(array_merge($validated, [
            'product_id' => $product,
        ]));

        if (! $result['success']) {
            return response()->json([
                'error' => $result['error'],
                'message' => $result['message'],
            ], $result['error'] === 'product_not_found' ? 404 : 422);
        }

        return response()->json([
            'success' => true,
            'balance' => $result['balance'],
        ]);
    }
}
