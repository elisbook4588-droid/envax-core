<?php

namespace App\Domains\Sales\Application;

use App\Domains\Cashier\Application\RegisterCashMovement;
use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Core\Application\AuditLogger;
use App\Domains\Pricing\Application\PriceQuoteException;
use App\Domains\Pricing\Application\QuoteProductPrice;
use App\Domains\Pricing\Application\QuoteProductTax;
use App\Domains\Warehouse\Application\RegisterStockMovement;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CaptureCashSale
{
    public function __construct(
        private AuditLogger $auditLogger,
        private RegisterCashMovement $cashMovement,
        private RegisterStockMovement $stockMovement,
        private QuoteProductPrice $priceQuote,
        private QuoteProductTax $taxQuote,
    ) {}

    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        $fingerprint = hash('sha256', json_encode([
            'cash_session_id' => (int) $input['cash_session_id'],
            'customer_id' => (int) $input['customer_id'],
            'currency' => strtoupper($input['currency'] ?? 'COP'),
            'lines' => array_map(fn (array $line): array => [
                (int) $line['product_id'], number_format((float) $line['quantity'], 4, '.', ''),
            ], $input['lines']),
            'payments' => array_map(fn (array $payment): array => [
                $payment['method'], number_format((float) $payment['amount'], 4, '.', ''),
            ], $input['payments']),
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($input, $fingerprint): array {
            $existing = DB::table('sales')->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if (! hash_equals((string) $existing->idempotency_fingerprint, $fingerprint)) {
                    throw new SaleOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otra venta.');
                }

                return $this->response($existing) + ['replayed' => true];
            }

            $session = EloquentCashSession::query()->whereKey($input['cash_session_id'])
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->lockForUpdate()->first();
            if (! $session || $session->status !== 'open') {
                throw new SaleOperationException('cash_session_not_open', 'La caja Core no existe o no está abierta.');
            }
            if (! DB::table('customers')->where('id', $input['customer_id'])->where('organization_id', $input['organization_id'])
                ->where('is_active', true)->whereNull('deleted_at')->exists()) {
                throw new SaleOperationException('customer_not_found', 'El cliente no existe o no está activo en la organización.');
            }

            $subtotal = 0.0;
            $taxTotal = 0.0;
            $total = 0.0;
            $lines = [];
            foreach ($input['lines'] as $line) {
                $product = EloquentProduct::query()->whereKey($line['product_id'])
                    ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                    ->where('is_active', true)->whereNull('deleted_at')->lockForUpdate()->first();
                if (! $product) {
                    throw new SaleOperationException('product_not_found', 'El producto no existe o no está activo en la sede.');
                }
                $quantity = round((float) $line['quantity'], 4);
                try {
                    $quote = $this->priceQuote->execute($input['organization_id'], $input['site_id'], (int) $product->id, $quantity, strtoupper($input['currency'] ?? 'COP'));
                } catch (PriceQuoteException $exception) {
                    throw new SaleOperationException($exception->error, $exception->getMessage());
                }
                $unitPrice = $quote['unit_price'];
                $tax = $this->taxQuote->execute(
                    $input['organization_id'], $input['site_id'], (int) $product->id, $quote['line_total'],
                );
                $lineTotal = $tax['total_amount'];
                $subtotal = round($subtotal + $tax['taxable_amount'], 4);
                $taxTotal = round($taxTotal + $tax['tax_amount'], 4);
                $total = round($total + $lineTotal, 4);
                $lines[] = compact('product', 'quantity', 'unitPrice', 'lineTotal', 'quote', 'tax');
            }
            if ($total <= 0) {
                throw new SaleOperationException('invalid_total', 'El total de la venta debe ser mayor que cero.');
            }
            $paid = round(array_sum(array_map(fn (array $payment): float => (float) $payment['amount'], $input['payments'])), 4);
            if (abs($paid - $total) > 0.0001) {
                throw new SaleOperationException('payment_total_mismatch', 'El pago en efectivo debe coincidir exactamente con el total.');
            }

            $sale = DB::table('sales')->insertGetId([
                'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'user_id' => $input['user_id'],
                'customer_id' => $input['customer_id'], 'cash_session_id' => $session->id,
                'sale_number' => 'ENVAX-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)), 'status' => 'completed',
                'subtotal_amount' => $subtotal, 'tax_total' => $taxTotal, 'total_amount' => $total,
                'currency' => strtoupper($input['currency'] ?? 'COP'),
                'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint,
                'completed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $saleRow = DB::table('sales')->where('id', $sale)->first();

            foreach ($lines as $line) {
                DB::table('sale_lines')->insert([
                    'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'sale_id' => $sale,
                    'product_id' => $line['product']->id, 'product_sku_snapshot' => $line['product']->sku,
                    'product_name_snapshot' => $line['product']->name, 'quantity' => $line['quantity'],
                    'unit_price' => $line['unitPrice'], 'line_total' => $line['lineTotal'],
                    'tax_code' => $line['tax']['tax_code'],
                    'tax_rate_percent' => $line['tax']['tax_rate_percent'],
                    'tax_included' => $line['tax']['tax_included'],
                    'taxable_amount' => $line['tax']['taxable_amount'],
                    'tax_amount' => $line['tax']['tax_amount'],
                    'price_tier_id' => $line['quote']['price_tier_id'],
                    'pricing_snapshot' => json_encode($line['quote'] + $line['tax'], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $movement = $this->stockMovement->execute([
                    'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'],
                    'operator_id' => $input['user_id'], 'product_id' => $line['product']->id,
                    'movement_type' => 'issue', 'quantity' => -$line['quantity'], 'from_location' => 'DEFAULT',
                    'reference_document' => $saleRow->sale_number, 'reference_type' => 'sale',
                    'evidence' => json_encode(['sale_id' => $sale, 'idempotency_key' => $input['idempotency_key']], JSON_THROW_ON_ERROR),
                ]);
                if (! ($movement['success'] ?? false)) {
                    throw new SaleOperationException($movement['error'] ?? 'stock_error', $movement['message'] ?? 'No se pudo actualizar inventario.');
                }
            }

            foreach ($input['payments'] as $index => $payment) {
                DB::table('sale_payments')->insert([
                    'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'sale_id' => $sale,
                    'method' => 'cash', 'amount' => (float) $payment['amount'], 'currency' => strtoupper($input['currency'] ?? 'COP'),
                    'status' => 'captured', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $this->cashMovement->execute([
                'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'], 'user_id' => $input['user_id'],
                'session_id' => $session->id, 'movement_type' => 'income', 'amount' => $total,
                'currency' => strtoupper($input['currency'] ?? 'COP'), 'description' => 'Venta '.$saleRow->sale_number,
                'reference_document' => $saleRow->sale_number, 'reference_type' => 'sale',
                'idempotency_key' => 'sale-cash-'.$input['idempotency_key'],
            ]);
            $this->auditLogger->log('sales.sale.completed', [
                'organization_id' => $input['organization_id'], 'user_id' => $input['user_id'],
                'subject_type' => 'sale', 'subject_id' => $sale, 'subject_reference' => $saleRow->sale_number,
            ], [], ['status' => 'completed', 'subtotal_amount' => $subtotal, 'tax_total' => $taxTotal, 'total_amount' => $total, 'line_count' => count($lines), 'payment_method' => 'cash']);

            return $this->response($saleRow) + ['replayed' => false];
        });
    }

    private function response(object $sale): array
    {
        return [
            'sale_id' => (int) $sale->id,
            'sale_number' => $sale->sale_number,
            'status' => $sale->status,
            'subtotal_amount' => (float) $sale->subtotal_amount,
            'tax_total' => (float) $sale->tax_total,
            'total_amount' => (float) $sale->total_amount,
        ];
    }
}
