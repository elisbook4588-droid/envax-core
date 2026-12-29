import { useState } from 'react';
import { AlertCircle, ArrowLeft, Check, ClipboardList, LoaderCircle, PackageCheck, Send } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';

type ApiError = { status: number; message: string };
type Order = { order_id: number; order_number: string; status: string; payment_status?: string };

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch(path, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers }, ...options });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw { status: response.status, message: body.message ?? 'Pedidos rechazó la operación.' } satisfies ApiError;
    return body as T;
}

function key(prefix: string) { return typeof crypto.randomUUID === 'function' ? `${prefix}-${crypto.randomUUID()}` : `${prefix}-${Date.now()}`; }

export default function OrderManagerDemo({ onBack }: { onBack: () => void }) {
    const [customerNumber, setCustomerNumber] = useState('');
    const [sku, setSku] = useState('');
    const [quantity, setQuantity] = useState('1');
    const [unitPrice, setUnitPrice] = useState('0');
    const [paymentRequired, setPaymentRequired] = useState(false);
    const [paymentStatus, setPaymentStatus] = useState('not_required');
    const [order, setOrder] = useState<Order | null>(null);
    const [notice, setNotice] = useState('Capturá un pedido; el backend validará cliente, producto y sede.');
    const [error, setError] = useState<ApiError | null>(null);
    const [busy, setBusy] = useState(false);

    async function capture() {
        setBusy(true); setError(null);
        try { const customer = await request<{ customer: { id: number } }>(`/api/v1/crm/customers/${encodeURIComponent(customerNumber.trim())}`); const product = await request<{ product: { id: number } }>(`/api/v1/warehouse/products/${encodeURIComponent(sku.trim())}`); const result = await request<Order>('/api/v1/orders', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key('order') }, body: JSON.stringify({ customer_id: customer.customer.id, payment_required: paymentRequired, lines: [{ product_id: product.product.id, quantity: Number(quantity), unit_price: Number(unitPrice) }] }) }); setOrder(result); setPaymentStatus(result.payment_status ?? (paymentRequired ? 'pending' : 'not_required')); setNotice(`Pedido ${result.order_number} capturado con cliente y SKU confirmados por sus dominios propietarios.`); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    async function recordPayment(status: 'authorized' | 'rejected') {
        if (!order) return;
        setBusy(true); setError(null);
        try { const result = await request<{ payment_status: string }>(`/api/v1/orders/${order.order_id}/payment-result`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'Idempotency-Key': key(`payment-${status}`) }, body: JSON.stringify({ status, payment_reference: `FRONT-${Date.now()}` }) }); setPaymentStatus(result.payment_status); setNotice(status === 'authorized' ? 'Pago autorizado por el contrato Cash; ahora se puede liberar el pedido.' : 'Pago rechazado; Orders bloqueará la liberación.'); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    async function transition(action: 'confirm' | 'release') {
        if (!order) return;
        setBusy(true); setError(null);
        try { const result = await request<Order>(`/api/v1/orders/${order.order_id}/${action}`, { method: 'POST', headers: { Accept: 'application/json', 'Idempotency-Key': key(`order-${action}`) } }); setOrder((current) => current ? { ...current, status: result.status } : current); setNotice(action === 'release' ? 'Pedido liberado: Orders validó disponibilidad antes de solicitar preparación.' : 'Pedido confirmado.'); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    return <div className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8"><div className="mx-auto max-w-4xl space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3"><Button variant="ghost" className="-ml-3 text-[#075fe4] hover:bg-blue-50" onClick={onBack}><ArrowLeft className="size-4" /> Volver al resumen</Button><Badge className="gap-1.5 border-0 bg-blue-50 text-[#075fe4] hover:bg-blue-50"><ClipboardList className="size-3.5" /> Orders · API real</Badge></div>
        <div><div className="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#075fe4]"><PackageCheck className="size-4" /> Composición OMS + WMS + CRM <ModuleStatusBadge status="PARCIAL" /></div><h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">Gestor de pedidos</h1><p className="mt-1 text-sm text-slate-500">Orders coordina referencias; no convierte cliente, producto y stock en una entidad gigante.</p></div>
        <div role="status" className="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">{notice}</div>
        {error && <div role="alert" className="flex gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><AlertCircle className="size-4 shrink-0" /> Error {error.status}: {error.message}</div>}
        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_8px_30px_rgba(16,45,88,0.04)]"><div className="grid gap-4 sm:grid-cols-2"><label className="text-sm font-semibold">Número de cliente CRM<input value={customerNumber} onChange={(event) => setCustomerNumber(event.target.value)} disabled={Boolean(order)} placeholder="CUS-001" className="mt-2 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /></label><label className="text-sm font-semibold">SKU Catalog/WMS<input value={sku} onChange={(event) => setSku(event.target.value)} disabled={Boolean(order)} placeholder="SKU-001" className="mt-2 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /></label><label className="text-sm font-semibold">Cantidad<input type="number" min="0.01" value={quantity} onChange={(event) => setQuantity(event.target.value)} disabled={Boolean(order)} className="mt-2 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /></label><label className="text-sm font-semibold">Precio unitario<input type="number" min="0" value={unitPrice} onChange={(event) => setUnitPrice(event.target.value)} disabled={Boolean(order)} className="mt-2 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /></label></div><label className="mt-4 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" checked={paymentRequired} onChange={(event) => setPaymentRequired(event.target.checked)} disabled={Boolean(order)} /> Requiere resultado de pago Cash antes de liberar</label><div className="mt-5 flex flex-wrap gap-2"><Button className="bg-[#075fe4] text-white hover:bg-[#054fbd]" onClick={() => void capture()} disabled={busy || Boolean(order) || !customerNumber.trim() || !sku.trim()}>{busy && !order ? <LoaderCircle className="size-4 animate-spin" /> : <ClipboardList className="size-4" />} Confirmar referencias y capturar</Button><Button variant="outline" onClick={() => void transition('confirm')} disabled={busy || !order || order.status !== 'draft'}><Check className="size-4" /> Confirmar</Button><Button variant="outline" onClick={() => void transition('release')} disabled={busy || !order || order.status !== 'confirmed'}><Send className="size-4" /> Liberar a preparación</Button></div>{order && paymentRequired && order.status !== 'in_preparation' && <div className="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4"><span className="text-sm text-slate-500">Pago: <strong className="text-[#102d58]">{paymentStatus}</strong></span><Button size="sm" variant="outline" onClick={() => void recordPayment('authorized')} disabled={busy || order.status === 'draft'}>Autorizar pago</Button><Button size="sm" variant="ghost" className="text-red-700" onClick={() => void recordPayment('rejected')} disabled={busy || order.status === 'draft'}>Rechazar pago</Button></div>}</section>
        {order && <section className="rounded-xl border border-slate-200 bg-white p-5"><div className="flex flex-wrap items-center justify-between gap-3"><div><p className="text-xs uppercase tracking-wide text-slate-400">Pedido</p><h2 className="mt-1 font-semibold">{order.order_number}</h2></div><Badge variant="outline">{order.status}</Badge></div><p className="mt-4 text-xs text-slate-500">La liberación no reserva ni descuenta stock en esta versión; sólo valida disponibilidad y publica la intención a WMS.</p></section>}
    </div></div>;
}
