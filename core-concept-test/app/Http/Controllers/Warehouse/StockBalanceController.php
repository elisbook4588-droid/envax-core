<?php

namespace App\Http\Controllers\Warehouse;

use App\Domains\Warehouse\Application\GetStockBalance;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controlador de consulta de saldo de stock.
 * Delegada al caso de uso GetStockBalance; no contiene reglas de negocio.
 *
 * Ruta: GET /api/v1/warehouse/products/{product}/balance
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 */
class StockBalanceController extends Controller
{
    public function show(Request $request, int $product, GetStockBalance $useCase): JsonResponse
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
