<?php

namespace App\Domains\Orders\Application;

use App\Domains\Orders\Infrastructure\EloquentOrder;
use App\Domains\Orders\Infrastructure\EloquentOrderLine;
use Illuminate\Support\Facades\DB;
use App\Domains\Core\Application\AuditLogger;

class TransitionOrder
{
    public function __construct(private AuditLogger $auditLogger) {}
    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        return DB::transaction(function () use ($input): array {
            $order = EloquentOrder::whereKey($input['order_id'])->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])->lockForUpdate()->first();
            if (! $order) throw new OrderOperationException('order_not_found', 'El pedido no existe en el contexto actual.');
            $fingerprint = hash('sha256', json_encode(['order_id' => $order->id, 'operation' => $input['operation']], JSON_THROW_ON_ERROR));
            $history = DB::table('order_status_history')->where('order_id', $order->id)->where('operation', $input['operation'])->where('idempotency_key', $input['idempotency_key'])->first();
            if ($history) return ['order_id' => (int) $order->id, 'status' => $history->to_status];
            $from = $order->status;
            $to = match ($input['operation']) {
                'confirm' => $from === 'draft' ? 'confirmed' : throw new OrderOperationException('invalid_transition', 'Solo un pedido draft puede confirmarse.'),
                'release' => $from === 'confirmed' ? 'in_preparation' : throw new OrderOperationException('invalid_transition', 'Solo un pedido confirmado puede liberarse.'),
                'cancel' => in_array($from, ['draft', 'confirmed'], true) ? 'cancelled' : throw new OrderOperationException('invalid_transition', 'El pedido ya fue liberado y no puede cancelarse en esta versión.'),
            };
            if ($input['operation'] === 'release') {
                if ((bool) $order->payment_required && $order->payment_status !== 'authorized') {
                    throw new OrderOperationException($order->payment_status === 'rejected' ? 'payment_rejected' : 'payment_pending', 'El pedido no tiene un resultado de pago autorizado.');
                }
                foreach (EloquentOrderLine::where('order_id', $order->id)->get() as $line) {
                    $available = (float) DB::table('stock_balances')->where('organization_id', $order->organization_id)->where('site_id', $order->site_id)->where('product_id', $line->product_id)->selectRaw('COALESCE(SUM(quantity_on_hand - quantity_reserved - quantity_blocked - quantity_in_quarantine), 0) as available')->value('available');
                    if ($available < (float) $line->quantity_remaining) throw new OrderOperationException('insufficient_availability', 'No hay disponibilidad suficiente para liberar el pedido.');
                }
                $order->released_at = now();
            }
            $order->status = $to; $order->save();
            DB::table('order_status_history')->insert(['organization_id' => $order->organization_id, 'site_id' => $order->site_id, 'order_id' => $order->id, 'from_status' => $from, 'to_status' => $to, 'changed_by' => $input['user_id'], 'operation' => $input['operation'], 'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint, 'changed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            $this->auditLogger->log('orders.order.'.$input['operation'], ['organization_id' => $order->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'order', 'subject_id' => $order->id, 'subject_reference' => $order->order_number], ['status' => $from], ['status' => $to]);
            return ['order_id' => (int) $order->id, 'status' => $order->status];
        });
    }
}
