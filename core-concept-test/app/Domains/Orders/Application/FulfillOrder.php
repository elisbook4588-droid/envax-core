<?php

namespace App\Domains\Orders\Application;

use App\Domains\Core\Application\AuditLogger;
use App\Domains\Orders\Infrastructure\EloquentOrder;
use Illuminate\Support\Facades\DB;

class FulfillOrder
{
    public function __construct(private AuditLogger $auditLogger) {}

    /** @param array<string,mixed> $input
     *  @return array{order_id:int,status:string,lines:array<int,array{order_line_id:int,quantity_fulfilled:float,quantity_remaining:float}>}
     */
    public function execute(array $input): array
    {
        return DB::transaction(function () use ($input): array {
            $order = EloquentOrder::whereKey($input['order_id'])
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->lockForUpdate()->first();
            if (! $order) throw new OrderOperationException('order_not_found', 'El pedido no existe en el contexto actual.');
            $fingerprint = hash('sha256', json_encode($input['lines'], JSON_THROW_ON_ERROR));
            $history = DB::table('order_status_history')->where('order_id', $order->id)->where('operation', 'fulfill')->where('idempotency_key', $input['idempotency_key'])->first();
            if ($history) {
                if (! hash_equals((string) $history->idempotency_fingerprint, $fingerprint)) {
                    throw new OrderOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro despacho.');
                }
                return $this->result($order->id);
            }
            if (! in_array($order->status, ['in_preparation', 'partially_fulfilled'], true)) {
                throw new OrderOperationException('invalid_transition', 'Solo se puede despachar un pedido liberado.');
            }

            $changed = [];
            foreach ($input['lines'] as $requested) {
                $line = DB::table('order_lines')->where('id', $requested['order_line_id'])->where('order_id', $order->id)
                    ->where('organization_id', $order->organization_id)->where('site_id', $order->site_id)->lockForUpdate()->first();
                if (! $line) throw new OrderOperationException('order_line_not_found', 'La línea no pertenece al pedido actual.');
                $wanted = (float) $requested['quantity'];
                $remaining = (float) $line->quantity_remaining;
                if ($wanted <= 0 || $wanted > $remaining) throw new OrderOperationException('invalid_fulfillment_quantity', 'La cantidad solicitada debe ser mayor a cero y no superar el faltante.');

                $balances = DB::table('stock_balances')->where('organization_id', $order->organization_id)
                    ->where('site_id', $order->site_id)->where('product_id', $line->product_id)->orderBy('id')->lockForUpdate()->get();
                $availableTotal = $balances->sum(fn ($balance) => max(0, (float) $balance->quantity_on_hand - (float) $balance->quantity_reserved - (float) $balance->quantity_blocked - (float) $balance->quantity_in_quarantine));
                $fulfilled = min($wanted, $availableTotal);
                $toIssue = $fulfilled;
                foreach ($balances as $balance) {
                    if ($toIssue <= 0) break;
                    $available = max(0, (float) $balance->quantity_on_hand - (float) $balance->quantity_reserved - (float) $balance->quantity_blocked - (float) $balance->quantity_in_quarantine);
                    $issued = min($toIssue, $available);
                    if ($issued <= 0) continue;
                    $newOnHand = round((float) $balance->quantity_on_hand - $issued, 4);
                    DB::table('stock_balances')->where('id', $balance->id)->update(['quantity_on_hand' => $newOnHand, 'quantity_available' => round($newOnHand - (float) $balance->quantity_reserved - (float) $balance->quantity_blocked - (float) $balance->quantity_in_quarantine, 4), 'updated_at' => now()]);
                    DB::table('stock_movements')->insert(['organization_id' => $order->organization_id, 'site_id' => $order->site_id, 'product_id' => $line->product_id, 'movement_type' => 'issue', 'quantity' => -$issued, 'from_location' => $balance->location, 'reference_document' => (string) $order->id, 'reference_type' => 'order', 'operator_id' => $input['user_id'], 'evidence' => json_encode(['order_line_id' => (int) $line->id], JSON_THROW_ON_ERROR), 'confirmed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
                    $toIssue = round($toIssue - $issued, 4);
                }
                $newFulfilled = round((float) $line->quantity_fulfilled + $fulfilled, 4);
                $newRemaining = round($remaining - $fulfilled, 4);
                DB::table('order_lines')->where('id', $line->id)->update(['quantity_fulfilled' => $newFulfilled, 'quantity_remaining' => $newRemaining, 'status' => $newRemaining == 0.0 ? 'fulfilled' : ($newFulfilled > 0 ? 'partially_fulfilled' : 'pending'), 'updated_at' => now()]);
                $changed[] = ['order_line_id' => (int) $line->id, 'quantity_fulfilled' => $newFulfilled, 'quantity_remaining' => $newRemaining];
            }

            $stillPending = DB::table('order_lines')->where('order_id', $order->id)->where('quantity_remaining', '>', 0)->exists();
            $from = $order->status;
            $order->status = $stillPending ? 'partially_fulfilled' : 'fulfilled';
            $order->save();
            DB::table('order_status_history')->insert(['organization_id' => $order->organization_id, 'site_id' => $order->site_id, 'order_id' => $order->id, 'from_status' => $from, 'to_status' => $order->status, 'changed_by' => $input['user_id'], 'operation' => 'fulfill', 'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint, 'changed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            $this->auditLogger->log('orders.order.fulfill', ['organization_id' => $order->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'order', 'subject_id' => $order->id, 'subject_reference' => $order->order_number], ['status' => $from], ['status' => $order->status, 'lines' => $changed]);

            return ['order_id' => (int) $order->id, 'status' => $order->status, 'lines' => $changed];
        });
    }

    private function result(int $orderId): array
    {
        $order = EloquentOrder::findOrFail($orderId);
        return ['order_id' => (int) $order->id, 'status' => $order->status, 'lines' => DB::table('order_lines')->where('order_id', $orderId)->get()->map(fn ($line) => ['order_line_id' => (int) $line->id, 'quantity_fulfilled' => (float) $line->quantity_fulfilled, 'quantity_remaining' => (float) $line->quantity_remaining])->all()];
    }
}
