<?php

namespace App\Http\Controllers\Warehouse;

use App\Domains\Warehouse\Application\RegisterCycleCount;
use App\Domains\Warehouse\Infrastructure\EloquentCycleCount;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controlador de conteos cíclicos.
 * Delegada al caso de uso RegisterCycleCount; no contiene reglas de negocio.
 *
 * Rutas:
 *   POST /api/v1/warehouse/counts
 *   GET  /api/v1/warehouse/counts/pending
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 */
class CycleCountController extends Controller
{
    public function store(Request $request, RegisterCycleCount $useCase): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|integer|min:1',
            'site_id' => 'required|integer|min:1',
            'created_by' => 'required|integer|min:1',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|integer|min:1',
            'lines.*.location' => 'required|string',
            'lines.*.lot_serial' => 'nullable|string',
            'lines.*.system_quantity' => 'required|numeric|min:0',
            'lines.*.counted_quantity' => 'required|numeric|min:0',
            'lines.*.evidence' => 'nullable|string',
        ]);

        $result = $useCase->execute($validated);

        if (! $result['success']) {
            return response()->json([
                'error' => $result['error'],
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'count_id' => $result['countId'],
            'message' => 'Conteo cíclico registrado (pendiente de revisión).',
        ], 201);
    }

    public function pending(Request $request): JsonResponse
    {
        $organizationId = (int) $request->query('organization_id', 0);
        $siteId = (int) $request->query('site_id', 0);

        if ($organizationId <= 0 || $siteId <= 0) {
            return response()->json([
                'error' => 'invalid_input',
                'message' => 'organization_id y site_id son requeridos.',
            ], 422);
        }

        $counts = EloquentCycleCount::where('organization_id', $organizationId)
            ->where('site_id', $siteId)
            ->where('status', 'pending_review')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'counts' => $counts->map(fn ($c) => [
                'id' => $c->id,
                'status' => $c->status,
                'created_by' => $c->created_by,
                'created_at' => $c->created_at,
            ]),
        ]);
    }
}
