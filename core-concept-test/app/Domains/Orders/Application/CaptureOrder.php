<?php

namespace App\Domains\Orders\Application;

use App\Domains\Orders\Infrastructure\EloquentOrder;
use App\Domains\Orders\Infrastructure\EloquentOrderLine;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Core\Application\AuditLogger;
use App\Domains\Pricing\Application\QuoteProductPrice;
use App\Domains\Pricing\Application\PriceQuoteException;
use Illuminate\Support\Facades\DB;

class CaptureOrder
{
    public function __construct(private AuditLogger $auditLogger, private QuoteProductPrice $priceQuote) {}
    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        $fingerprintLines = array_map(fn (array $line) => ['product_id' => (int) $line['product_id'], 'quantity' => (float) $line['quantity']], $input['lines']);
        $fingerprint = hash('sha256', json_encode(['customer_id' => $input['customer_id'], 'payment_required' => (bool) ($input['payment_required'] ?? false), 'currency' => strtoupper($input['currency'] ?? 'USD'), 'lines' => $fingerprintLines], JSON_THROW_ON_ERROR));
        return DB::transaction(function () use ($input, $fingerprint): array {
            $existing = EloquentOrder::where('organization_id', $input['organization_id'])->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if ($existing->idempotency_fingerprint !== $fingerprint) throw new OrderOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro pedido.');
                return ['order_id' => (int) $existing->id, 'order_number' => $existing->order_number, 'status' => $existing->status];
            }
            $customer = DB::table('customers')->where('id', $input['customer_id'])->where('organization_id', $input['organization_id'])->where('is_active', true)->first();
            if (! $customer) throw new OrderOperationException('customer_not_found', 'El cliente no existe o no está activo en la organización.');
            $total = 0.0;
            $lines = [];
            foreach ($input['lines'] as $line) {
                $product = EloquentProduct::whereKey($line['product_id'])->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])->where('is_active', true)->first();
                if (! $product) throw new OrderOperationException('product_not_found', 'El producto no existe o no está activo en la sede.');
                $quantity = (float) $line['quantity'];
                try { $quote = $this->priceQuote->execute((int) $input['organization_id'], (int) $input['site_id'], (int) $product->id, $quantity, strtoupper($input['currency'] ?? 'USD')); }
                catch (PriceQuoteException $exception) { throw new OrderOperationException($exception->error, $exception->getMessage()); }
                $total += $quote['line_total'];
                $lines[] = [$product, $quantity, $quote];
            }
            $paymentRequired = (bool) ($input['payment_required'] ?? false);
            $order = EloquentOrder::create(['organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'order_number' => 'ORD-'.now()->format('YmdHis').'-'.random_int(100, 999), 'customer_id' => $customer->id, 'status' => 'draft', 'total_amount' => $total, 'currency' => $input['currency'] ?? 'USD', 'payment_required' => $paymentRequired, 'payment_status' => $paymentRequired ? 'pending' : 'not_required', 'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint]);
            foreach ($lines as [$product, $quantity, $quote]) EloquentOrderLine::create(['organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'order_id' => $order->id, 'product_id' => $product->id, 'product_sku_snapshot' => $product->sku, 'quantity_ordered' => $quantity, 'quantity_remaining' => $quantity, 'unit_price' => $quote['unit_price'], 'price_tier_id' => $quote['price_tier_id'], 'pricing_snapshot' => json_encode($quote, JSON_THROW_ON_ERROR), 'status' => 'pending']);
            $this->auditLogger->log('orders.order.captured', ['organization_id' => $order->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'order', 'subject_id' => $order->id, 'subject_reference' => $order->order_number], [], ['status' => $order->status, 'total_amount' => (float) $order->total_amount, 'line_count' => count($lines)]);
            return ['order_id' => (int) $order->id, 'order_number' => $order->order_number, 'status' => $order->status];
        });
    }
}
