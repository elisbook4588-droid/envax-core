<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Core\Infrastructure\EloquentSite;
use App\Domains\Sales\Application\CaptureCashSale;
use App\Domains\Sales\Application\SaleOperationException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function store(Request $request, CaptureCashSale $capture): JsonResponse
    {
        $user = $request->user();
        $organizationId = (int) ($user?->organization_id ?? 0);
        $siteId = (int) ($user?->current_site_id ?? 0);
        abort_unless($user?->hasPermission('sales.create') && $organizationId > 0 && $siteId > 0
            && DB::table('organization_user')->where('organization_id', $organizationId)->where('user_id', $user->id)->exists()
            && DB::table('site_user')->where('site_id', $siteId)->where('user_id', $user->id)->exists()
            && EloquentSite::query()->whereKey($siteId)->where('organization_id', $organizationId)->where('is_active', true)->exists(), 403);

        $key = (string) $request->header('Idempotency-Key', '');
        abort_if($key === '' || strlen($key) > 120, 422, 'Idempotency-Key is required and must be at most 120 characters.');
        $validated = $request->validate([
            'cash_session_id' => 'required|integer|min:1',
            'customer_id' => 'required|integer|min:1',
            'currency' => 'nullable|string|size:3',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|integer|min:1',
            'lines.*.quantity' => 'required|numeric|gt:0',
            'lines.*.unit_price' => 'required|numeric|gte:0',
            'payments' => 'required|array|size:1',
            'payments.*.method' => 'required|in:cash',
            'payments.*.amount' => 'required|numeric|gt:0',
        ]);

        try {
            $result = $capture->execute($validated + [
                'organization_id' => $organizationId, 'site_id' => $siteId,
                'user_id' => (int) $user->id, 'idempotency_key' => $key,
            ]);

            $status = ($result['replayed'] ?? false) ? 200 : 201;
            unset($result['replayed']);
            return response()->json(['success' => true] + $result, $status);
        } catch (SaleOperationException $exception) {
            $status = match ($exception->error) {
                'customer_not_found', 'product_not_found', 'cash_session_not_open' => 404,
                'idempotency_conflict', 'insufficient_stock' => 409,
                default => 422,
            };
            return response()->json(['error' => $exception->error, 'message' => $exception->getMessage()], $status);
        }
    }
}
