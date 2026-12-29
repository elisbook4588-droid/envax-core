<?php

namespace App\Domains\Orders\Application;

use App\Domains\Core\Application\AuditLogger;
use App\Domains\Orders\Infrastructure\EloquentOrder;
use Illuminate\Support\Facades\DB;

class RecordPaymentResult
{
    public function __construct(private AuditLogger $auditLogger) {}

    /** @param array<string,mixed> $input */
    public function execute(array $input): array
    {
        return DB::transaction(function () use ($input): array {
            $order = EloquentOrder::whereKey($input['order_id'])->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])->lockForUpdate()->first();
            if (! $order) throw new OrderOperationException('order_not_found', 'El pedido no existe en el contexto actual.');
            $fingerprint = hash('sha256', json_encode(['order_id' => $order->id, 'status' => $input['status'], 'payment_reference' => $input['payment_reference']], JSON_THROW_ON_ERROR));
            $existing = DB::table('order_status_history')->where('order_id', $order->id)->where('operation', 'payment_result')->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if (! hash_equals((string) $existing->idempotency_fingerprint, $fingerprint)) {
                    throw new OrderOperationException('idempotency_conflict', 'La clave de idempotencia ya fue usada con otro resultado de pago.');
                }

                return ['order_id' => (int) $order->id, 'payment_status' => $order->payment_status, 'payment_reference' => $order->payment_reference];
            }
            if (! $order->payment_required) throw new OrderOperationException('payment_not_required', 'El pedido no requiere resultado de pago.');
            if (! in_array($order->status, ['draft', 'confirmed'], true)) throw new OrderOperationException('invalid_payment_transition', 'No se puede cambiar el pago después de liberar el pedido.');
            $order->payment_status = $input['status'];
            $order->payment_reference = $input['payment_reference'];
            $order->save();
            DB::table('order_status_history')->insert(['organization_id' => $order->organization_id, 'site_id' => $order->site_id, 'order_id' => $order->id, 'from_status' => $order->status, 'to_status' => $order->status, 'changed_by' => $input['user_id'], 'operation' => 'payment_result', 'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint, 'reason' => $input['status'], 'changed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            $this->auditLogger->log('orders.payment.resulted', ['organization_id' => $order->organization_id, 'user_id' => $input['user_id'], 'subject_type' => 'order', 'subject_id' => $order->id, 'subject_reference' => $order->order_number], ['payment_status' => 'pending'], ['payment_status' => $order->payment_status, 'payment_reference' => $order->payment_reference]);
            return ['order_id' => (int) $order->id, 'payment_status' => $order->payment_status, 'payment_reference' => $order->payment_reference];
        });
    }
}
