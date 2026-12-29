<?php

namespace App\Http\Controllers\Purchases;

use App\Domains\Core\Application\AuditLogger;
use App\Domains\Warehouse\Application\RegisterStockMovement;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Warehouse\Concerns\AuthorizesWarehouseContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    use AuthorizesWarehouseContext;

    public function store(Request $request): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireWarehousePermission($request, 'purchases.create');
        $context = $this->warehouseContext($request);
        $data = $request->validate([
            'supplier.supplier_number' => 'required|string|max:80', 'supplier.name' => 'required|string|max:255',
            'currency' => 'nullable|string|size:3', 'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|integer|min:1', 'lines.*.quantity' => 'required|numeric|gt:0', 'lines.*.unit_cost' => 'required|numeric|gte:0',
        ]);
        $key = $this->idempotencyKey($request); $fingerprint = hash('sha256', json_encode($data));

        $result = DB::transaction(function () use ($data, $context, $key, $fingerprint): array {
            $existing = DB::table('purchase_orders')->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->where('idempotency_key', $key)->first();
            if ($existing) {
                abort_unless(hash_equals($existing->idempotency_fingerprint, $fingerprint), 409, 'idempotency_conflict');
                return ['purchase_id' => (int) $existing->id, 'purchase_number' => $existing->purchase_number, '_replayed' => true];
            }
            $supplier = DB::table('suppliers')->where('organization_id', $context['organization_id'])->where('supplier_number', $data['supplier']['supplier_number'])->first();
            if (! $supplier) {
                $supplierId = DB::table('suppliers')->insertGetId(['organization_id' => $context['organization_id'], 'supplier_number' => $data['supplier']['supplier_number'], 'name' => $data['supplier']['name'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            } else { $supplierId = (int) $supplier->id; }
            $number = 'PO-'.Str::upper(Str::random(12));
            $purchaseId = DB::table('purchase_orders')->insertGetId(['organization_id' => $context['organization_id'], 'site_id' => $context['site_id'], 'supplier_id' => $supplierId, 'user_id' => $context['user_id'], 'purchase_number' => $number, 'status' => 'open', 'currency' => $data['currency'] ?? 'COP', 'idempotency_key' => $key, 'idempotency_fingerprint' => $fingerprint, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($data['lines'] as $line) {
                $product = DB::table('products')->where('id', $line['product_id'])->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->where('is_active', true)->whereNull('deleted_at')->first();
                abort_unless($product, 404, 'product_not_found');
                DB::table('purchase_order_lines')->insert(['organization_id' => $context['organization_id'], 'site_id' => $context['site_id'], 'purchase_order_id' => $purchaseId, 'product_id' => $product->id, 'product_sku_snapshot' => $product->sku, 'product_name_snapshot' => $product->name, 'quantity_ordered' => $line['quantity'], 'quantity_received' => 0, 'unit_cost' => $line['unit_cost'], 'created_at' => now(), 'updated_at' => now()]);
            }
            return ['purchase_id' => $purchaseId, 'purchase_number' => $number, '_replayed' => false];
        });
        $status = $result['_replayed'] ? 200 : 201; unset($result['_replayed']);
        return response()->json(['success' => true] + $result, $status);
    }

    public function receive(Request $request, int $purchase, RegisterStockMovement $stock, AuditLogger $audit): JsonResponse
    {
        $this->rejectClientContext($request); $this->requireWarehousePermission($request, 'purchases.receive'); $context = $this->warehouseContext($request);
        $data = $request->validate(['lines' => 'required|array|min:1', 'lines.*.purchase_order_line_id' => 'required|integer|min:1', 'lines.*.quantity' => 'required|numeric|gt:0']);
        $key = $this->idempotencyKey($request); $fingerprint = hash('sha256', json_encode(['purchase' => $purchase, 'lines' => $data['lines']]));
        $result = DB::transaction(function () use ($purchase, $data, $key, $fingerprint, $context, $stock, $audit): array {
            $order = DB::table('purchase_orders')->where('id', $purchase)->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->lockForUpdate()->first();
            abort_unless($order, 404, 'purchase_not_found');
            $replay = DB::table('purchase_receipts')->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->where('idempotency_key', $key)->first();
            if ($replay) { abort_unless(hash_equals($replay->idempotency_fingerprint, $fingerprint), 409, 'idempotency_conflict'); return ['receipt_id' => (int) $replay->id, 'receipt_number' => $replay->receipt_number, '_replayed' => true]; }
            $receiptNumber = 'REC-'.Str::upper(Str::random(12));
            $receiptId = DB::table('purchase_receipts')->insertGetId(['organization_id' => $context['organization_id'], 'site_id' => $context['site_id'], 'purchase_order_id' => $purchase, 'user_id' => $context['user_id'], 'receipt_number' => $receiptNumber, 'idempotency_key' => $key, 'idempotency_fingerprint' => $fingerprint, 'received_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            foreach ($data['lines'] as $entry) {
                $line = DB::table('purchase_order_lines')->where('id', $entry['purchase_order_line_id'])->where('purchase_order_id', $purchase)->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->lockForUpdate()->first();
                abort_unless($line, 404, 'purchase_line_not_found');
                abort_if((float) $line->quantity_received + (float) $entry['quantity'] > (float) $line->quantity_ordered, 409, 'received_quantity_exceeds_order');
                $movement = $stock->execute(['product_id' => $line->product_id, 'organization_id' => $context['organization_id'], 'site_id' => $context['site_id'], 'movement_type' => 'receipt', 'quantity' => $entry['quantity'], 'to_location' => 'DEFAULT', 'reference_type' => 'purchase_receipt', 'reference_document' => $receiptNumber, 'operator_id' => $context['user_id'], 'evidence' => json_encode(['purchase_id' => $purchase, 'receipt_id' => $receiptId])]);
                abort_unless($movement['success'] ?? false, 422, $movement['error'] ?? 'stock_receipt_failed');
                DB::table('purchase_receipt_lines')->insert(['purchase_receipt_id' => $receiptId, 'purchase_order_line_id' => $line->id, 'product_id' => $line->product_id, 'quantity' => $entry['quantity'], 'created_at' => now(), 'updated_at' => now()]);
                DB::table('purchase_order_lines')->where('id', $line->id)->update(['quantity_received' => (float) $line->quantity_received + (float) $entry['quantity'], 'updated_at' => now()]);
            }
            $remaining = DB::table('purchase_order_lines')->where('purchase_order_id', $purchase)->whereColumn('quantity_received', '<', 'quantity_ordered')->exists();
            DB::table('purchase_orders')->where('id', $purchase)->update(['status' => $remaining ? 'partially_received' : 'received', 'updated_at' => now()]);
            $audit->log('purchases.receipt.confirmed', ['organization_id' => $context['organization_id'], 'user_id' => $context['user_id'], 'subject_type' => 'purchase_receipt', 'subject_id' => $receiptId, 'subject_reference' => $receiptNumber], [], ['purchase_id' => $purchase, 'line_count' => count($data['lines'])]);
            return ['receipt_id' => $receiptId, 'receipt_number' => $receiptNumber, '_replayed' => false];
        });
        $status = $result['_replayed'] ? 200 : 201; unset($result['_replayed']);
        return response()->json(['success' => true] + $result, $status);
    }

    private function idempotencyKey(Request $request): string { return (string) ($request->header('Idempotency-Key') ?: abort(422, 'Falta Idempotency-Key.')); }
}
