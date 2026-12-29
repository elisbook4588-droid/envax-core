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
    public function show(Request $request, int $sale): JsonResponse
    {
        $user = $request->user();
        $organizationId = (int) ($user?->organization_id ?? 0);
        $siteId = (int) ($user?->current_site_id ?? 0);
        abort_unless($user?->hasPermission('sales.view') && $organizationId > 0 && $siteId > 0
            && DB::table('organization_user')->where('organization_id', $organizationId)->where('user_id', $user->id)->exists()
            && DB::table('site_user')->where('site_id', $siteId)->where('user_id', $user->id)->exists()
            && EloquentSite::query()->whereKey($siteId)->where('organization_id', $organizationId)->where('is_active', true)->exists(), 403);

        $receipt = DB::table('sales')->where('id', $sale)->where('organization_id', $organizationId)
            ->where('site_id', $siteId)->first();
        abort_unless($receipt, 404);
        $customer = DB::table('customers')->where('id', $receipt->customer_id)
            ->where('organization_id', $organizationId)->first(['customer_number', 'name']);
        $lines = DB::table('sale_lines')->where('sale_id', $receipt->id)
            ->where('organization_id', $organizationId)->where('site_id', $siteId)->orderBy('id')->get();
        $payments = DB::table('sale_payments')->where('sale_id', $receipt->id)
            ->where('organization_id', $organizationId)->where('site_id', $siteId)->orderBy('id')->get();

        return response()->json(['success' => true, 'receipt' => [
            'sale_id' => (int) $receipt->id,
            'sale_number' => $receipt->sale_number,
            'status' => $receipt->status,
            'completed_at' => $receipt->completed_at,
            'currency' => $receipt->currency,
            'customer' => $customer ? ['number' => $customer->customer_number, 'name' => $customer->name] : null,
            'subtotal_amount' => (float) $receipt->subtotal_amount,
            'tax_total' => (float) $receipt->tax_total,
            'total_amount' => (float) $receipt->total_amount,
            'lines' => $lines->map(fn (object $line): array => [
                'sku' => $line->product_sku_snapshot,
                'name' => $line->product_name_snapshot,
                'quantity' => (float) $line->quantity,
                'unit_price' => (float) $line->unit_price,
                'tax_code' => $line->tax_code,
                'tax_rate_percent' => $line->tax_rate_percent === null ? null : (float) $line->tax_rate_percent,
                'tax_included' => $line->tax_included === null ? null : (bool) $line->tax_included,
                'taxable_amount' => (float) $line->taxable_amount,
                'tax_amount' => (float) $line->tax_amount,
                'line_total' => (float) $line->line_total,
            ])->values(),
            'payments' => $payments->map(fn (object $payment): array => [
                'method' => $payment->method, 'amount' => (float) $payment->amount,
                'currency' => $payment->currency, 'status' => $payment->status,
            ])->values(),
        ]]);
    }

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
