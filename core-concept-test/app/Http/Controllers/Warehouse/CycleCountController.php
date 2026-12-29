<?php

namespace App\Http\Controllers\Warehouse;

use App\Domains\Warehouse\Application\RegisterCycleCount;
use App\Domains\Warehouse\Application\ApproveCycleCount;
use App\Domains\Warehouse\Application\CycleCountReviewException;
use App\Domains\Warehouse\Application\RequestCycleCountRecount;
use App\Domains\Warehouse\Infrastructure\EloquentCycleCount;
use App\Domains\Warehouse\Infrastructure\EloquentCycleCountLine;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Warehouse\Concerns\AuthorizesWarehouseContext;

class CycleCountController extends Controller
{
    use AuthorizesWarehouseContext;

    public function store(Request $request, RegisterCycleCount $useCase): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'sometimes|integer|min:1',
            'device_id' => 'required|string|max:128',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|integer|min:1',
            'lines.*.location' => 'required|string|max:255',
            'lines.*.lot_serial' => 'nullable|string|max:255',
            'lines.*.counted_quantity' => 'required|numeric|min:0',
            'lines.*.evidence' => 'nullable|string|max:1000',
        ]);

        if (blank($request->header('Idempotency-Key'))) {
            return response()->json([
                'success' => false,
                'error' => 'invalid_input',
                'message' => 'El header Idempotency-Key es requerido.',
            ], 422);
        }

        $user = $request->user();
        $organizationId = (int) ($user->organization_id ?? 0);
        $siteId = (int) ($user->current_site_id ?? 0);

        abort_if(
            $organizationId <= 0 ||
            $siteId <= 0 ||
            ! DB::table('organization_user')->where('organization_id', $organizationId)->where('user_id', $user->id)->exists() ||
            ! DB::table('site_user')->where('site_id', $siteId)->where('user_id', $user->id)->exists() ||
            ! EloquentSite::whereKey($siteId)->where('organization_id', $organizationId)->where('is_active', true)->exists() ||
            ! $user->hasPermission('warehouse.counts.create'),
            403,
        );

        if (array_key_exists('site_id', $validated) && (int) $validated['site_id'] !== $siteId) {
            abort(403);
        }

        $result = $useCase->execute([
            ...$validated,
            'organization_id' => $organizationId,
            'site_id' => $siteId,
            'created_by' => (int) $user->id,
            'idempotency_key' => (string) $request->header('Idempotency-Key', ''),
        ]);

        if (! $result['success']) {
            $status = $result['error'] === 'idempotency_conflict' ? 409 : 422;

            return response()->json([
                'success' => false,
                'error' => $result['error'],
                'message' => $result['message'],
            ], $status);
        }

        return response()->json([
            'success' => true,
            'count_id' => $result['countId'],
            'message' => 'Conteo cíclico registrado (pendiente de revisión).',
        ], 201);
    }

    public function pending(Request $request): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);
        $this->requireWarehousePermission($request, 'warehouse.counts.view');

        $counts = EloquentCycleCount::where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])
            ->where('status', 'pending_review')
            ->orderBy('created_at', 'desc')
            ->get();

        $lines = EloquentCycleCountLine::query()
            ->join('products', function ($join) use ($context) {
                $join->on('products.id', '=', 'cycle_count_lines.product_id')
                    ->where('products.organization_id', $context['organization_id'])
                    ->where('products.site_id', $context['site_id'])
                    ->whereNull('products.deleted_at');
            })
            ->where('cycle_count_lines.organization_id', $context['organization_id'])
            ->where('cycle_count_lines.site_id', $context['site_id'])
            ->whereIn('cycle_count_lines.cycle_count_id', $counts->pluck('id'))
            ->orderBy('cycle_count_lines.id')
            ->get([
                'cycle_count_lines.cycle_count_id',
                'cycle_count_lines.product_id',
                'products.sku',
                'products.name',
                'products.uom',
                'cycle_count_lines.location',
                'cycle_count_lines.system_quantity',
                'cycle_count_lines.counted_quantity',
                'cycle_count_lines.difference',
            ])
            ->groupBy('cycle_count_id');

        return response()->json([
            'success' => true,
            'counts' => $counts->map(fn ($c) => [
                'id' => (int) $c->id,
                'status' => $c->status,
                'created_at' => $c->created_at?->toISOString(),
                'lines' => ($lines->get($c->id, collect()))->map(fn ($line) => [
                    'product_id' => (int) $line->product_id,
                    'sku' => $line->sku,
                    'name' => $line->name,
                    'uom' => $line->uom,
                    'location' => $line->location,
                    'expected' => (float) $line->system_quantity,
                    'system_quantity' => (float) $line->system_quantity,
                    'observed' => (float) $line->counted_quantity,
                    'counted_quantity' => (float) $line->counted_quantity,
                    'difference' => (float) $line->difference,
                ])->values()->all(),
            ]),
        ]);
    }

    public function approve(Request $request, int $count, ApproveCycleCount $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);
        $this->requireWarehousePermission($request, 'warehouse.counts.approve');

        try {
            $result = $useCase->execute(
                $count,
                $context['organization_id'],
                $context['site_id'],
                $context['user_id'],
                (string) $request->header('Idempotency-Key', ''),
            );

            return response()->json([
                'success' => true,
                'count_id' => $result['countId'],
                'status' => $result['status'],
                'movement_id' => $result['movementId'],
                'movement_ids' => $result['movementIds'],
            ]);
        } catch (CycleCountReviewException $exception) {
            return response()->json([
                'success' => false,
                'error' => $exception->error,
                'message' => $exception->getMessage(),
            ], $exception->error === 'not_found' ? 404 : ($exception->error === 'invalid_state' ? 409 : 422));
        }
    }

    public function recount(Request $request, int $count, RequestCycleCountRecount $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);
        $this->requireWarehousePermission($request, 'warehouse.counts.recount');

        try {
            $result = $useCase->execute(
                $count,
                $context['organization_id'],
                $context['site_id'],
                $context['user_id'],
                (string) $request->header('Idempotency-Key', ''),
            );

            return response()->json([
                'success' => true,
                'count_id' => $result['countId'],
                'status' => $result['status'],
            ]);
        } catch (CycleCountReviewException $exception) {
            return response()->json([
                'success' => false,
                'error' => $exception->error,
                'message' => $exception->getMessage(),
            ], $exception->error === 'not_found' ? 404 : ($exception->error === 'invalid_state' ? 409 : 422));
        }
    }
}
