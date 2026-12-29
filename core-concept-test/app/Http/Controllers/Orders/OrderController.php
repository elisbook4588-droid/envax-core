<?php

namespace App\Http\Controllers\Orders;

use App\Domains\Orders\Application\CaptureOrder;
use App\Domains\Orders\Application\OrderOperationException;
use App\Domains\Orders\Application\TransitionOrder;
use App\Domains\Orders\Application\RecordPaymentResult;
use App\Domains\Orders\Application\FulfillOrder;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Domains\Core\Infrastructure\EloquentSite;

class OrderController extends Controller
{
    public function store(Request $request, CaptureOrder $useCase): JsonResponse
    {
        $context = $this->context($request, 'orders.create');
        $validated = $request->validate(['customer_id' => 'required|integer|min:1', 'currency' => 'nullable|string|size:3', 'payment_required' => 'nullable|boolean', 'lines' => 'required|array|min:1', 'lines.*.product_id' => 'required|integer|min:1', 'lines.*.quantity' => 'required|numeric|gt:0', 'lines.*.unit_price' => 'sometimes|numeric|gte:0']);
        try { return response()->json(['success' => true] + $useCase->execute($context + $validated + ['idempotency_key' => $this->key($request)]), 201); }
        catch (OrderOperationException $exception) { return $this->failure($exception); }
    }

    public function transition(Request $request, int $order, string $operation, TransitionOrder $useCase): JsonResponse
    {
        $permission = match ($operation) { 'confirm' => 'orders.confirm', 'release' => 'orders.release', 'cancel' => 'orders.create', default => abort(404) };
        $context = $this->context($request, $permission);
        try { return response()->json(['success' => true] + $useCase->execute($context + ['order_id' => $order, 'operation' => $operation, 'idempotency_key' => $this->key($request)])); }
        catch (OrderOperationException $exception) { return $this->failure($exception); }
    }

    public function confirm(Request $request, int $order, TransitionOrder $useCase): JsonResponse { return $this->transition($request, $order, 'confirm', $useCase); }

    public function release(Request $request, int $order, TransitionOrder $useCase): JsonResponse { return $this->transition($request, $order, 'release', $useCase); }

    public function cancel(Request $request, int $order, TransitionOrder $useCase): JsonResponse { return $this->transition($request, $order, 'cancel', $useCase); }

    public function fulfill(Request $request, int $order, FulfillOrder $useCase): JsonResponse
    {
        $validated = $request->validate(['lines' => 'required|array|min:1', 'lines.*.order_line_id' => 'required|integer|min:1|distinct', 'lines.*.quantity' => 'required|numeric|gt:0']);
        $context = $this->context($request, 'orders.fulfill');
        try { return response()->json(['success' => true] + $useCase->execute($context + $validated + ['order_id' => $order, 'idempotency_key' => $this->key($request)])); }
        catch (OrderOperationException $exception) { return $this->failure($exception); }
    }

    public function paymentResult(Request $request, int $order, RecordPaymentResult $useCase): JsonResponse
    {
        $validated = $request->validate(['status' => 'required|in:authorized,rejected', 'payment_reference' => 'required|string|max:255']);
        // "authorized" is a manual staff verification, never a claim that a provider authorized funds.
        // Keep it behind a separate permission from recording a rejected/failed attempt.
        $permission = $validated['status'] === 'authorized' ? 'orders.payment.verify' : 'orders.payment';
        $context = $this->context($request, $permission);
        try { return response()->json(['success' => true] + $useCase->execute($context + $validated + ['order_id' => $order, 'idempotency_key' => $this->key($request)])); }
        catch (OrderOperationException $exception) { return $this->failure($exception); }
    }

    private function context(Request $request, string $permission): array
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
        $user = $request->user(); $organizationId = (int) ($user?->organization_id ?? 0); $siteId = (int) ($user?->current_site_id ?? 0);
        abort_unless($user && $organizationId > 0 && $siteId > 0 && DB::table('organization_user')->where('organization_id', $organizationId)->where('user_id', $user->id)->exists() && DB::table('site_user')->where('site_id', $siteId)->where('user_id', $user->id)->exists() && EloquentSite::query()->whereKey($siteId)->where('organization_id', $organizationId)->where('is_active', true)->exists(), 403);
        return ['organization_id' => $organizationId, 'site_id' => $siteId, 'user_id' => (int) $user->id];
    }

    private function key(Request $request): string { return (string) ($request->header('Idempotency-Key') ?: abort(422, 'Falta Idempotency-Key.')); }

    private function failure(OrderOperationException $exception): JsonResponse
    {
        $status = match ($exception->error) { 'customer_not_found', 'product_not_found', 'order_not_found', 'order_line_not_found' => 404, 'insufficient_availability', 'invalid_transition', 'idempotency_conflict', 'payment_pending', 'payment_rejected', 'invalid_payment_transition' => 409, default => 422 };
        return response()->json(['error' => $exception->error, 'message' => $exception->getMessage()], $status);
    }
}
