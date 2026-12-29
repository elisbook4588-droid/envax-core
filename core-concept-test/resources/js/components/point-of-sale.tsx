import { useEffect, useState } from 'react';
import { AlertCircle, ArrowLeft, BadgeCheck, LoaderCircle, ReceiptText, Search, ShoppingCart } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type ApiError = { status: number; message: string };
type CashSession = { session_id: number; currency: string; expected_amount: number } | null;
type Quote = {
    sku: string; price_tier_id: number; minimum_quantity: number; unit_price: number; quantity: number;
    currency: string; tax_code: string | null; tax_rate_percent: number; tax_included: boolean;
    taxable_amount: number; tax_amount: number; total_amount: number;
};
type Receipt = {
    sale_id: number; sale_number: string; currency: string; subtotal_amount: number; tax_total: number; total_amount: number;
    customer: { number: string; name: string } | null;
    lines: Array<{ sku: string; name: string; quantity: number; unit_price: number; tax_code: string | null; tax_rate_percent: number | null; tax_included: boolean | null; taxable_amount: number; tax_amount: number; line_total: number }>;
};

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' });
    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
    if (csrf) headers.set('X-CSRF-TOKEN', csrf);
    new Headers(options.headers).forEach((value, name) => headers.set(name, value));
    const response = await fetch(path, { credentials: 'same-origin', ...options, headers });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw { status: response.status, message: body.message ?? body.error ?? `La operación falló (${response.status}).` } satisfies ApiError;
    return body as T;
}

const money = (value: number, currency = 'COP') => new Intl.NumberFormat('es-CO', { style: 'currency', currency, maximumFractionDigits: 2 }).format(value);
const idempotencyKey = () => `pos-sale-${crypto.randomUUID()}`;

export default function PointOfSale({ onBack, onOpenCash }: { onBack: () => void; onOpenCash: () => void }) {
    const [cashSession, setCashSession] = useState<CashSession>(null);
    const [checkingSession, setCheckingSession] = useState(true);
    const [customerNumber, setCustomerNumber] = useState('ENVAX-LOCAL-001');
    const [sku, setSku] = useState('');
    const [quantity, setQuantity] = useState('1');
    const [quote, setQuote] = useState<Quote | null>(null);
    const [receipt, setReceipt] = useState<Receipt | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<ApiError | null>(null);
    const [notice, setNotice] = useState('El precio, impuesto y total salen de Pricing para la cantidad indicada.');

    useEffect(() => {
        void request<{ session: CashSession }>('/api/v1/cash/sessions/current')
            .then((result) => setCashSession(result.session))
            .catch((caught) => setError(caught as ApiError))
            .finally(() => setCheckingSession(false));
    }, []);

    async function quoteProduct() {
        setBusy(true); setError(null); setReceipt(null); setQuote(null);
        try {
            const product = await request<{ product: { sku: string } }>(`/api/v1/warehouse/products/${encodeURIComponent(sku.trim())}`);
            const result = await request<Quote>(`/api/v1/pricing/products/${encodeURIComponent(product.product.sku)}/quote?quantity=${encodeURIComponent(quantity)}&currency=COP`);
            setQuote(result); setNotice(`${result.sku}: precio vigente confirmado con el perfil tributario de Pricing.`);
        } catch (caught) { setError(caught as ApiError); }
        finally { setBusy(false); }
    }

    async function completeSale() {
        if (!cashSession || !quote) return;
        setBusy(true); setError(null);
        try {
            const customer = await request<{ customer: { id: number; name: string } }>(`/api/v1/crm/customers/${encodeURIComponent(customerNumber.trim())}`);
            const sale = await request<{ sale_id: number }>('/api/v1/sales', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Idempotency-Key': idempotencyKey() },
                body: JSON.stringify({
                    cash_session_id: cashSession.session_id,
                    customer_id: customer.customer.id,
                    currency: 'COP',
                    lines: [{ product_id: (await request<{ product: { id: number } }>(`/api/v1/warehouse/products/${encodeURIComponent(quote.sku)}`)).product.id, quantity: Number(quantity) }],
                    payments: [{ method: 'cash', amount: quote.total_amount }],
                }),
            });
            const result = await request<{ receipt: Receipt }>(`/api/v1/sales/${sale.sale_id}/receipt`);
            setReceipt(result.receipt); setNotice(`Venta ${result.receipt.sale_number} cobrada y comprobante guardado.`);
        } catch (caught) { setError(caught as ApiError); }
        finally { setBusy(false); }
    }

    return <main className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8"><div className="mx-auto max-w-5xl space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3"><Button variant="ghost" className="-ml-3 text-[#075fe4]" onClick={onBack}><ArrowLeft className="size-4" /> Volver al resumen</Button><Badge className="border-0 bg-blue-50 text-[#075fe4] hover:bg-blue-50"><ShoppingCart className="mr-1 size-3.5" /> POS · venta real</Badge></div>
        <header><h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">Punto de venta</h1><p className="mt-1 text-sm text-slate-500">Cotizá desde Pricing, cobrá en la caja abierta y guardá el comprobante con el impuesto aplicado.</p></header>
        {error && <div role="alert" className="flex gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><AlertCircle className="size-4 shrink-0" />{error.message}</div>}
        <div role="status" className="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">{notice}</div>
        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="font-semibold">Caja</h2><p className="mt-1 text-sm text-slate-500">{checkingSession ? 'Consultando turno…' : cashSession ? `Turno #${cashSession.session_id} · saldo esperado ${money(cashSession.expected_amount, cashSession.currency)}` : 'No hay un turno de caja abierto en la sede.'}</p></div>{!checkingSession && !cashSession && <Button variant="outline" onClick={onOpenCash}>Abrir caja</Button>}</div>
            {!receipt && <><div className="mt-5 grid gap-4 sm:grid-cols-3"><Field label="Cliente"><input value={customerNumber} onChange={(event) => setCustomerNumber(event.target.value)} placeholder="Número de cliente" className={inputClass} disabled={Boolean(quote)} /></Field><Field label="SKU"><input value={sku} onChange={(event) => { setSku(event.target.value); setQuote(null); }} placeholder="ENVAX-LOCAL-VASO-7OZ" className={inputClass} disabled={Boolean(quote)} /></Field><Field label="Cantidad"><input type="number" min="0.0001" step="0.0001" value={quantity} onChange={(event) => { setQuantity(event.target.value); setQuote(null); }} className={inputClass} disabled={Boolean(quote)} /></Field></div>
                <div className="mt-5 flex flex-wrap gap-2">{!quote ? <Button className="bg-[#075fe4] text-white hover:bg-[#054fbd]" disabled={busy || checkingSession || !cashSession || !sku.trim() || Number(quantity) <= 0} onClick={() => void quoteProduct()}>{busy ? <LoaderCircle className="size-4 animate-spin" /> : <Search className="size-4" />} Cotizar</Button> : <><Button variant="outline" onClick={() => { setQuote(null); setReceipt(null); }}>Cambiar producto</Button><Button className="bg-[#075fe4] text-white hover:bg-[#054fbd]" disabled={busy || !cashSession} onClick={() => void completeSale()}>{busy ? <LoaderCircle className="size-4 animate-spin" /> : <BadgeCheck className="size-4" />} Cobrar {money(quote.total_amount, quote.currency)}</Button></>}</div></>}
        </section>
        {quote && !receipt && <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><div className="flex items-start justify-between gap-3"><div><p className="text-xs text-slate-500">Cotización confirmada</p><h2 className="mt-1 font-semibold">{quote.sku} · {quote.quantity} unidades</h2><p className="mt-1 text-xs text-slate-500">Nivel desde {quote.minimum_quantity} unidades · precio de lista {money(quote.unit_price, quote.currency)} c/u</p></div><Badge variant="outline">{quote.tax_code ? `${quote.tax_code} ${quote.tax_rate_percent}%` : 'Sin impuesto configurado'}</Badge></div><dl className="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm"><div className="flex justify-between gap-3"><dt className="text-slate-500">Base gravable</dt><dd>{money(quote.taxable_amount, quote.currency)}</dd></div><div className="flex justify-between gap-3"><dt className="text-slate-500">Impuesto {quote.tax_code ? `(${quote.tax_code} ${quote.tax_rate_percent}%${quote.tax_included ? ', incluido' : ''})` : ''}</dt><dd>{money(quote.tax_amount, quote.currency)}</dd></div><div className="flex justify-between gap-3 border-t border-slate-100 pt-3 text-base font-semibold"><dt>Total a cobrar</dt><dd>{money(quote.total_amount, quote.currency)}</dd></div></dl></section>}
        {receipt && <section className="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-6"><div className="flex flex-wrap items-start justify-between gap-3"><div><p className="text-xs text-emerald-700">Comprobante persistido</p><h2 className="mt-1 text-xl font-semibold">{receipt.sale_number}</h2><p className="mt-1 text-sm text-slate-500">{receipt.customer?.name} · {receipt.customer?.number}</p></div><Badge className="border-0 bg-emerald-50 text-emerald-800"><ReceiptText className="mr-1 size-3.5" /> Cobrado</Badge></div><div className="mt-5 overflow-x-auto"><table className="w-full min-w-[620px] text-left text-sm"><thead className="bg-slate-50 text-xs text-slate-500"><tr><th className="px-3 py-2">Producto</th><th className="px-3 py-2 text-right">Cant.</th><th className="px-3 py-2 text-right">Base</th><th className="px-3 py-2 text-right">Impuesto</th><th className="px-3 py-2 text-right">Total</th></tr></thead><tbody>{receipt.lines.map((line) => <tr key={line.sku} className="border-t border-slate-100"><td className="px-3 py-3"><strong>{line.name}</strong><span className="block text-xs text-slate-500">{line.sku}{line.tax_code ? ` · ${line.tax_code} ${line.tax_rate_percent}%` : ''}</span></td><td className="px-3 py-3 text-right">{line.quantity}</td><td className="px-3 py-3 text-right">{money(line.taxable_amount, receipt.currency)}</td><td className="px-3 py-3 text-right">{money(line.tax_amount, receipt.currency)}</td><td className="px-3 py-3 text-right font-semibold">{money(line.line_total, receipt.currency)}</td></tr>)}</tbody></table></div><dl className="ml-auto mt-4 max-w-sm space-y-2 text-sm"><Row label="Subtotal gravable" value={money(receipt.subtotal_amount, receipt.currency)} /><Row label="Impuestos" value={money(receipt.tax_total, receipt.currency)} /><Row label="Total cobrado" value={money(receipt.total_amount, receipt.currency)} strong /></dl><div className="mt-5 flex flex-wrap gap-2"><Button variant="outline" onClick={() => { setReceipt(null); setQuote(null); setSku(''); setQuantity('1'); }}>Nueva venta</Button><span className="inline-flex items-center gap-1.5 self-center text-xs text-emerald-800"><BadgeCheck className="size-4" /> Venta, inventario, caja y auditoría se registraron en una transacción.</span></div></section>}
        {!cashSession && !checkingSession && <p className="text-xs text-slate-500">El POS requiere una sesión de caja abierta. La venta se bloqueará hasta que el turno esté disponible.</p>}
    </div></main>;
}

const inputClass = 'mt-1.5 h-11 w-full rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-[#075fe4] disabled:bg-slate-50';
function Field({ label, children }: { label: string; children: React.ReactNode }) { return <label className="block text-sm font-semibold">{label}{children}</label>; }
function Row({ label, value, strong = false }: { label: string; value: string; strong?: boolean }) { return <div className={`flex justify-between gap-4 ${strong ? 'border-t border-slate-100 pt-2 text-base font-semibold' : 'text-slate-600'}`}><dt>{label}</dt><dd className="text-[#102d58]">{value}</dd></div>; }
