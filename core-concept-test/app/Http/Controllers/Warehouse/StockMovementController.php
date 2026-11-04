<?php

namespace App\Http\Controllers\Warehouse;

use App\Domains\Warehouse\Application\RegisterStockMovement;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controlador de movimientos de stock.
 * Delegada al caso de uso RegisterStockMovement; no contiene reglas de negocio.
 *
 * Rutas: POST /api/v1/warehouse/movements
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 */
class StockMovementController extends Controller
{
    public function store(Request $request, RegisterStockMovement $useCase): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|integer|min:1',
            'site_id' => 'required|integer|min:1',
            'product_id' => 'required|integer|min:1',
            'movement_type' => 'required|in:receipt,issue,transfer,adjustment,count',
            'quantity' => 'required|numeric',
            'operator_id' => 'required|integer|min:1',
            'from_location' => 'nullable|string',
            'to_location' => 'nullable|string',
            'lot_serial' => 'nullable|string',
            'reference_document' => 'nullable|string',
            'reference_type' => 'nullable|string',
            'evidence' => 'nullable|string',
            'confirmed_at' => 'nullable|date',
        ]);

        $result = $useCase->execute($validated);

        if (! $result['success']) {
            return response()->json([
                'error' => $result['error'],
                'message' => $result['message'],
            ], $this->statusForError($result['error']));
        }

        return response()->json([
            'success' => true,
            'message' => 'Movimiento de stock registrado.',
        ], 201);
    }

    private function statusForError(string $error): int
    {
        return match ($error) {
            'product_not_found' => 404,
            'insufficient_stock' => 409,
            'invalid_movement' => 422,
            default => 500,
        };
    }
}
