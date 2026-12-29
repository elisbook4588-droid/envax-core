<?php

namespace App\Http\Controllers\Warehouse;

use App\Domains\Warehouse\Application\RegisterStockMovement;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Warehouse\Concerns\AuthorizesWarehouseContext;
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
    use AuthorizesWarehouseContext;

    public function store(Request $request, RegisterStockMovement $useCase): JsonResponse
    {
        // No existe todavía un permiso Warehouse específico para movimientos en
        // el starter. El mínimo seguro vigente es auth+verified+membresía activa
        // de organización/sede; el operador se deriva del usuario autenticado.
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);

        $validated = $request->validate([
            'product_id' => 'required|integer|min:1',
            'movement_type' => 'required|in:receipt,issue,transfer,adjustment,count',
            'quantity' => 'required|numeric',
            'from_location' => 'nullable|string',
            'to_location' => 'nullable|string',
            'lot_serial' => 'nullable|string',
            'reference_document' => 'nullable|string',
            'reference_type' => 'nullable|string',
            'evidence' => 'nullable|string',
            'confirmed_at' => 'nullable|date',
        ]);

        $result = $useCase->execute(array_merge($validated, $context, [
            'operator_id' => $context['user_id'],
        ]));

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
