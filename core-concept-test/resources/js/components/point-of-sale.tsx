import { useEffect, useMemo, useRef, useState } from 'react';
import { AlertCircle, ArrowLeft, BadgeCheck, Barcode, Check, ChevronDown, CircleUserRound, LoaderCircle, Minus, Plus, ReceiptText, Search, ShoppingBag, Trash2, Wifi, WifiOff } from 'lucide-react';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';

type ApiError = { status: number; message: string };
type CashSession = { session_id: number; currency: string; expected_amount: number; user_name?: string | null } | null;
type PackagingUnit = { code: string; label: string; factor: number; barcode: string | null; is_base: boolean };
type Product = { id: number; sku: string; name: string; barcode: string | null; unit: string; stock_available: number; prices: Array<{ minimum_quantity: number; unit_price: number; currency: string }>; packaging_units: PackagingUnit[] };
type Quote = { sku: string; price_tier_id: number; minimum_quantity: number; unit_price: number; quantity: number; currency: string; tax_code: string | null; tax_rate_percent: number; tax_included: boolean; taxable_amount: number; tax_amount: number; total_amount: number };
type CartLine = { product: Product; count: number; packaging: PackagingUnit; quote: Quote | null; pricing: boolean };
type Receipt = { sale_id: number; sale_number: string; currency: string; subtotal_amount: number; tax_total: number; total_amount: number; customer: { number: string; name: string } | null; lines: Array<{ sku: string; name: string; quantity: number; unit_price: number; tax_code: string | null; tax_rate_percent: number | null; taxable_amount: number; tax_amount: number; line_total: number }> };

type PendingCashSale = {
    key: string;
    sessionId: number;
    payload: {
        cash_session_id: number;
        customer_id: number;
        currency: 'COP';
        lines: { product_id: number; quantity: number }[];
        payments: { method: 'cash'; amount: number }[];
    };
};

const PENDING_CASH_SALE_STORAGE_KEY = 'envax.pos.pending-cash-sale.v1';

function restorePendingCashSale(): PendingCashSale | null {
    if (typeof window === 'undefined') return null;
    try {
        const serialized = window.localStorage.getItem(PENDING_CASH_SALE_STORAGE_KEY);
        if (!serialized) return null;
        const pending = JSON.parse(serialized) as PendingCashSale;
        if (!pending || typeof pending.key !== 'string' || !pending.key.startsWith('pos-sale-')
            || !Number.isSafeInteger(pending.sessionId) || !pending.payload
            || pending.payload.cash_session_id !== pending.sessionId
            || !Number.isSafeInteger(pending.payload.customer_id)
            || !Array.isArray(pending.payload.lines) || pending.payload.lines.length === 0
            || !Array.isArray(pending.payload.payments) || pending.payload.payments.length !== 1
            || pending.payload.payments[0]?.method !== 'cash') return null;
        return pending;
    } catch {
        return null;
    }
}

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

export default function PointOfSale({ onBack, onOpenCash }: { onBack: () => void; onOpenCash: () => void }) {
    const [cashSession, setCashSession] = useState<CashSession>(null);
    const [checkingSession, setCheckingSession] = useState(true);
    const [online, setOnline] = useState(typeof navigator === 'undefined' || navigator.onLine);
    const [search, setSearch] = useState('');
    const [products, setProducts] = useState<Product[]>([]);
    const [searching, setSearching] = useState(false);
    const [lines, setLines] = useState<CartLine[]>([]);
    const [customerNumber, setCustomerNumber] = useState('');
    const [customer, setCustomer] = useState<{ id: number; name: string; number: string } | null>(null);
    const [checkingCustomer, setCheckingCustomer] = useState(false);
    const [step, setStep] = useState<'sale' | 'payment'>('sale');
    const [mobileCartOpen, setMobileCartOpen] = useState(false);
    const [receipt, setReceipt] = useState<Receipt | null>(null);
    const [pendingSale, setPendingSale] = useState<PendingCashSale | null>(restorePendingCashSale);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<ApiError | null>(null);
    const searchRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        void request<{ session: CashSession }>('/api/v1/cash/sessions/current')
            .then((result) => setCashSession(result.session))
            .catch((caught) => setError(caught as ApiError))
            .finally(() => setCheckingSession(false));
    }, []);

    useEffect(() => {
        const onlineHandler = () => setOnline(true);
        const offlineHandler = () => setOnline(false);
        window.addEventListener('online', onlineHandler);
        window.addEventListener('offline', offlineHandler);
        return () => { window.removeEventListener('online', onlineHandler); window.removeEventListener('offline', offlineHandler); };
    }, []);

    useEffect(() => {
        const term = search.trim();
        if (term.length < 2) { setProducts([]); setSearching(false); return; }
        let active = true;
        setSearching(true);
        const timer = window.setTimeout(() => {
            void request<{ products: Product[] }>(`/api/v1/warehouse/products?q=${encodeURIComponent(term)}`)
                .then((result) => { if (active) setProducts(result.products); })
                .catch((caught) => { if (active) setError(caught as ApiError); })
                .finally(() => { if (active) setSearching(false); });
        }, 180);
        return () => { active = false; window.clearTimeout(timer); };
    }, [search]);

    const total = useMemo(() => lines.reduce((sum, line) => sum + (line.quote?.total_amount ?? 0), 0), [lines]);
    const itemCount = lines.reduce((sum, line) => sum + line.count, 0);
    const readyToContinue = Boolean(cashSession && lines.length && customer && !pendingSale && lines.every((line) => line.quote && !line.pricing) && !busy);

    async function getQuote(product: Product, count: number, packaging: PackagingUnit): Promise<Quote> {
        const quantity = count * packaging.factor;
        return request<Quote>(`/api/v1/pricing/products/${encodeURIComponent(product.sku)}/quote?quantity=${encodeURIComponent(quantity)}&currency=COP`);
    }

    async function addProduct(product: Product) {
        setError(null);
        const existing = lines.find((line) => line.product.id === product.id);
        const packaging = existing?.packaging ?? product.packaging_units.find((unit) => unit.is_base) ?? { code: product.unit, label: product.unit, factor: 1, barcode: product.barcode, is_base: true };
        const count = (existing?.count ?? 0) + 1;
        setBusy(true);
        try {
            const quote = await getQuote(product, count, packaging);
            setLines((current) => existing
                ? current.map((line) => line.product.id === product.id ? { ...line, count, packaging, quote, pricing: false } : line)
                : [...current, { product, count, packaging, quote, pricing: false }]);
            setSearch(''); setProducts([]); setStep('sale');
            window.requestAnimationFrame(() => searchRef.current?.focus());
        } catch (caught) { setError(caught as ApiError); }
        finally { setBusy(false); }
    }

    async function updateLine(id: number, count: number, packaging?: PackagingUnit) {
        const line = lines.find((item) => item.product.id === id);
        if (!line) return;
        const nextPackaging = packaging ?? line.packaging;
        const nextCount = Math.max(1, count);
        setLines((current) => current.map((item) => item.product.id === id ? { ...item, count: nextCount, packaging: nextPackaging, quote: null, pricing: true } : item));
        setError(null);
        try {
            const quote = await getQuote(line.product, nextCount, nextPackaging);
            setLines((current) => current.map((item) => item.product.id === id && item.count === nextCount && item.packaging.code === nextPackaging.code ? { ...item, quote, pricing: false } : item));
        } catch (caught) {
            setLines((current) => current.map((item) => item.product.id === id ? { ...item, pricing: false } : item));
            setError(caught as ApiError);
        }
    }

    function removeLine(id: number) { setLines((current) => current.filter((line) => line.product.id !== id)); }

    async function findCustomer() {
        if (!customerNumber.trim()) return;
        setCheckingCustomer(true); setError(null); setCustomer(null);
        try {
            const result = await request<{ customer: { id: number; name: string; customer_number: string } }>(`/api/v1/crm/customers/${encodeURIComponent(customerNumber.trim())}`);
            setCustomer({ id: result.customer.id, name: result.customer.name, number: result.customer.customer_number });
        } catch (caught) { setError(caught as ApiError); }
        finally { setCheckingCustomer(false); }
    }

    async function submitPendingSale(pending: PendingCashSale) {
        // Preserve the exact payload and idempotency key even when the HTTP response is lost.
        if (!cashSession || cashSession.session_id !== pending.sessionId) {
            setError({ status: 409, message: 'Hay una venta pendiente de otra sesión de caja. Verifica su estado antes de continuar.' });
            return;
        }
        setBusy(true); setError(null);
        try {
            const sale = await request<{ sale_id: number }>('/api/v1/sales', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Idempotency-Key': pending.key },
                body: JSON.stringify(pending.payload),
            });
            const result = await request<{ receipt: Receipt }>('/api/v1/sales/' + sale.sale_id + '/receipt');
            // Only mark the operation resolved after retrieving the authoritative receipt.
            window.localStorage.removeItem(PENDING_CASH_SALE_STORAGE_KEY);
            setPendingSale(null);
            setReceipt(result.receipt);
            setStep('sale');
        } catch (caught) {
            // Do not create a new sale key on retry. The first request may already have committed.
            setError(caught as ApiError);
        } finally {
            setBusy(false);
        }
    }

    async function completeSale() {
        if (pendingSale) {
            await submitPendingSale(pendingSale);
            return;
        }
        if (!cashSession || !customer || !lines.length || lines.some((line) => !line.quote)) return;

        const pending: PendingCashSale = {
            key: 'pos-sale-' + crypto.randomUUID(),
            sessionId: cashSession.session_id,
            payload: {
                cash_session_id: cashSession.session_id,
                customer_id: customer.id,
                currency: 'COP',
                lines: lines.map((line) => ({ product_id: line.product.id, quantity: line.count * line.packaging.factor })),
                payments: [{ method: 'cash', amount: total }],
            },
        };
        try {
            // Persist before sending to survive a reload or mobile browser interruption.
            window.localStorage.setItem(PENDING_CASH_SALE_STORAGE_KEY, JSON.stringify(pending));
        } catch {
            setError({ status: 0, message: 'No se pudo guardar la operación pendiente en este dispositivo. No se ha enviado la venta.' });
            return;
        }
        setPendingSale(pending);
        await submitPendingSale(pending);
    }

    function startNewSale() { setReceipt(null); setLines([]); setCustomer(null); setCustomerNumber(''); setStep('sale'); setSearch(''); window.requestAnimationFrame(() => searchRef.current?.focus()); }

    const cart = <div className="flex h-full min-h-0 flex-col">
        <div className="flex items-start justify-between border-b border-slate-100 px-5 py-4"><div><h2 className="font-semibold text-[#142640]">Venta actual</h2><p className="mt-0.5 text-xs text-slate-500">{itemCount} {itemCount === 1 ? 'unidad' : 'unidades'} · {lines.length} {lines.length === 1 ? 'producto' : 'productos'}</p></div><ShoppingBag className="size-5 text-slate-400" /></div>
        <div className="flex-1 space-y-3 overflow-y-auto p-4">
            {lines.length === 0 ? <div className="grid min-h-44 place-items-center px-5 text-center"><div><div className="mx-auto grid size-11 place-items-center rounded-full bg-slate-100 text-slate-400"><ShoppingBag className="size-5" /></div><p className="mt-3 text-sm font-medium text-slate-600">La venta está vacía</p><p className="mt-1 text-xs text-slate-400">Busca o escanea para agregar un producto.</p></div></div> : lines.map((line) => <article key={line.product.id} className="rounded-lg border border-slate-200 p-3">
                <div className="flex items-start justify-between gap-2"><div className="min-w-0"><h3 className="truncate text-sm font-semibold text-[#142640]">{line.product.name}</h3><p className="mt-0.5 text-xs text-slate-500">{line.product.sku} · disponible {line.product.stock_available} {line.product.unit}</p></div><button type="button" aria-label={`Quitar ${line.product.name}`} onClick={() => removeLine(line.product.id)} className="rounded p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-[#075fe4]"><Trash2 className="size-4" /></button></div>
                <div className="mt-3 grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3"><label className="min-w-0 text-[11px] text-slate-500">Presentación<select aria-label={`Presentación de ${line.product.name}`} value={line.packaging.code} disabled={line.pricing} onChange={(event) => { const next = line.product.packaging_units.find((unit) => unit.code === event.target.value); if (next) void updateLine(line.product.id, line.count, next); }} className="mt-1 h-9 w-full rounded-md border border-slate-200 bg-white px-2 text-xs text-[#142640] focus:border-[#075fe4] focus:outline-none">{(line.product.packaging_units.length ? line.product.packaging_units : [line.packaging]).map((unit) => <option key={unit.code} value={unit.code}>{unit.label} · {unit.factor} {line.product.unit}</option>)}</select></label><div className="text-right"><span className="block text-[11px] text-slate-500">Cantidad</span><div className="mt-1 flex h-9 items-center rounded-md border border-slate-200"><button type="button" aria-label="Restar una unidad" disabled={line.count <= 1 || line.pricing} onClick={() => void updateLine(line.product.id, line.count - 1)} className="grid h-full w-8 place-items-center text-slate-600 disabled:opacity-30"><Minus className="size-3.5" /></button><span className="min-w-7 text-center text-sm font-semibold">{line.count}</span><button type="button" aria-label="Sumar una unidad" disabled={line.pricing} onClick={() => void updateLine(line.product.id, line.count + 1)} className="grid h-full w-8 place-items-center text-slate-600 disabled:opacity-30"><Plus className="size-3.5" /></button></div></div></div>
                <div className="mt-3 flex items-center justify-between border-t border-slate-100 pt-2 text-xs"><span className="text-slate-500">{line.pricing ? 'Actualizando precio…' : line.quote ? `${money(line.quote.unit_price, line.quote.currency)} / ${line.product.unit}${line.quote.tax_code ? ` · ${line.quote.tax_code} ${line.quote.tax_rate_percent}%` : ''}` : 'Precio por confirmar'}</span><strong className="text-sm text-[#142640]">{line.quote ? money(line.quote.total_amount, line.quote.currency) : '—'}</strong></div>
            </article>)}
        </div>
        <div className="border-t border-slate-200 bg-white p-4">
            <label className="block text-xs font-semibold text-slate-600">Cliente</label>
            {customer ? <div className="mt-2 flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5"><div className="min-w-0"><p className="truncate text-sm font-semibold text-emerald-900">{customer.name}</p><p className="text-xs text-emerald-700">{customer.number}</p></div><button type="button" onClick={() => setCustomer(null)} className="text-xs font-medium text-emerald-800 underline">Cambiar</button></div> : <div className="mt-1.5 flex gap-2"><input value={customerNumber} onChange={(event) => { setCustomerNumber(event.target.value); setCustomer(null); }} onKeyDown={(event) => { if (event.key === 'Enter') void findCustomer(); }} placeholder="Número de cliente" className="h-10 min-w-0 flex-1 rounded-md border border-slate-200 px-3 text-sm outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100" /><Button variant="outline" className="h-10 px-3" disabled={!customerNumber.trim() || checkingCustomer} onClick={() => void findCustomer()}>{checkingCustomer ? <LoaderCircle className="size-4 animate-spin" /> : <CircleUserRound className="size-4" />}<span className="sr-only sm:not-sr-only">Buscar</span></Button></div>}
            <div className="mt-4 flex items-end justify-between border-t border-slate-100 pt-3"><span className="text-sm font-medium text-slate-500">Total</span><span className="text-2xl font-semibold tracking-tight text-[#142640]">{lines.some((line) => !line.quote || line.pricing) ? 'Calculando…' : money(total)}</span></div>
            {step === 'sale' ? <Button className="mt-3 h-11 w-full bg-[#075fe4] text-white hover:bg-[#054fbd]" disabled={!readyToContinue} onClick={() => setStep('payment')}>Continuar</Button> : <div className="mt-3 space-y-3"><div className="rounded-lg border border-blue-100 bg-blue-50 p-3"><p className="text-sm font-semibold text-[#102d58]">Pago en efectivo</p><p className="mt-1 text-xs leading-5 text-blue-900/75">Este flujo solo registra efectivo. Otros medios de pago aún no están habilitados.</p></div><div className="grid grid-cols-2 gap-2"><Button variant="outline" onClick={() => setStep('sale')}>Volver a la venta</Button><Button className="bg-[#075fe4] text-white hover:bg-[#054fbd]" disabled={busy || !readyToContinue} onClick={() => void completeSale()}>{busy ? <LoaderCircle className="size-4 animate-spin" /> : <Check className="size-4" />} Registrar pago</Button></div></div>}
        </div>
    </div>;

    return <div className="min-h-screen bg-[#f5f7fb] pb-20 text-[#142640] md:pb-0">
        <header className="flex min-h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 sm:px-6"><div className="flex min-w-0 items-center gap-3"><Button variant="ghost" size="icon" aria-label="Volver al inicio" onClick={onBack} className="shrink-0 text-slate-600"><ArrowLeft className="size-4" /></Button><div className="min-w-0"><div className="flex items-center gap-2"><span className="truncate text-sm font-semibold tracking-tight">ENVAX <span className="font-normal text-slate-400">/</span> Venta rápida</span><ModuleStatusBadge status="PARCIAL" /></div><p className="mt-0.5 truncate text-xs text-slate-500">{checkingSession ? 'Consultando turno…' : cashSession ? `Caja abierta · ${cashSession.user_name ?? 'Cajero'} · turno #${cashSession.session_id}` : 'Caja cerrada'}</p></div></div><span className={`inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${online ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800'}`}>{online ? <Wifi className="size-3.5" /> : <WifiOff className="size-3.5" />}{online ? 'En línea' : 'Sin conexión'}</span></header>
        {pendingSale && !receipt && <div role="alert" className="mx-4 mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 sm:mx-6">
            <span>Existe un cobro pendiente de verificar. No registres otra venta hasta recuperar el resultado.</span>
            <Button type="button" variant="outline" disabled={busy || !cashSession || cashSession.session_id !== pendingSale.sessionId}
                onClick={() => void submitPendingSale(pendingSale)}>Reintentar el mismo registro</Button>
        </div>}
        {error && <div role="alert" className="mx-4 mt-3 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-800 sm:mx-6"><AlertCircle className="size-4 shrink-0" />{error.message}</div>}
        {receipt ? <section className="mx-auto max-w-3xl px-4 py-10 sm:px-6"><div className="rounded-xl border border-emerald-200 bg-white p-5 sm:p-7"><div className="flex items-start justify-between gap-4"><div><div className="flex items-center gap-2 text-sm font-medium text-emerald-800"><BadgeCheck className="size-4" /> Venta registrada</div><h1 className="mt-2 text-2xl font-semibold">{receipt.sale_number}</h1><p className="mt-1 text-sm text-slate-500">{receipt.customer?.name} · {receipt.customer?.number}</p></div><p className="text-xl font-semibold">{money(receipt.total_amount, receipt.currency)}</p></div><div className="mt-5 divide-y divide-slate-100 border-y border-slate-100">{receipt.lines.map((line, index) => <div key={`${line.sku}-${index}`} className="flex justify-between gap-4 py-3 text-sm"><div><strong>{line.name}</strong><span className="block text-xs text-slate-500">{line.sku} · {line.quantity} unidades</span></div><span className="font-medium">{money(line.line_total, receipt.currency)}</span></div>)}</div><div className="mt-4 space-y-2 text-sm"><ReceiptRow label="Base gravable" value={money(receipt.subtotal_amount, receipt.currency)} /><ReceiptRow label="Impuestos" value={money(receipt.tax_total, receipt.currency)} /><ReceiptRow label="Total cobrado" value={money(receipt.total_amount, receipt.currency)} strong /></div><Button className="mt-6 w-full bg-[#075fe4] text-white hover:bg-[#054fbd] sm:w-auto" onClick={startNewSale}>Nueva venta</Button></div></section> : <div className="mx-auto grid max-w-[1500px] gap-4 px-4 py-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_390px] lg:gap-5 lg:px-8 lg:py-5">
            <section className="min-h-[calc(100vh-6.5rem)] rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
                <div className="max-w-3xl"><label htmlFor="pos-search" className="text-sm font-semibold text-[#142640]">Buscar o escanear producto</label><div className="relative mt-2"><Search className="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-[#075fe4]" /><input ref={searchRef} id="pos-search" value={search} onChange={(event) => setSearch(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter' && products.length === 1) void addProduct(products[0]); }} placeholder="Nombre, código de barras, referencia o SKU" autoComplete="off" className="h-14 w-full rounded-lg border border-slate-300 bg-white pl-12 pr-12 text-base outline-none placeholder:text-slate-400 focus:border-[#075fe4] focus:ring-4 focus:ring-blue-100" /><Barcode className="pointer-events-none absolute right-4 top-1/2 size-5 -translate-y-1/2 text-slate-400" /></div><p className="mt-2 text-xs text-slate-500">Escribe al menos 2 caracteres o escanea un código.</p></div>
                {search.trim().length < 2 ? <div className="grid min-h-[42vh] place-items-center text-center"><div className="max-w-sm px-5"><div className="mx-auto grid size-14 place-items-center rounded-xl bg-blue-50 text-[#075fe4]"><Search className="size-6" /></div><h1 className="mt-4 text-lg font-semibold">Busca o escanea para comenzar</h1><p className="mt-1 text-sm leading-6 text-slate-500">Los productos aparecerán aquí cuando los necesites.</p></div></div> : <div className="mt-5 max-w-4xl"><div className="mb-2 flex items-center justify-between text-xs text-slate-500"><span>Resultados de Warehouse</span>{searching && <LoaderCircle className="size-4 animate-spin" />}</div>{!searching && products.length === 0 ? <div className="rounded-lg border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">No encontramos productos con “{search}”. Prueba con el SKU o código de barras.</div> : <ul className="divide-y divide-slate-100 rounded-lg border border-slate-200">{products.map((product) => { const price = product.prices.find((item) => item.currency === 'COP'); const inCart = lines.some((line) => line.product.id === product.id); return <li key={product.id} className="flex items-center gap-3 px-3 py-3.5 sm:px-4"><div className="grid size-9 shrink-0 place-items-center rounded-md bg-slate-100 text-slate-500"><ShoppingBag className="size-4" /></div><div className="min-w-0 flex-1"><p className="truncate text-sm font-semibold">{product.name}</p><p className="mt-0.5 truncate text-xs text-slate-500">{product.sku}{product.barcode ? ` · ${product.barcode}` : ''} · {product.stock_available} {product.unit} disponibles</p></div><div className="hidden min-w-24 text-right sm:block"><p className="text-sm font-semibold">{price ? money(price.unit_price, price.currency) : 'Sin tarifa'}</p><p className="text-[11px] text-slate-400">{price ? `desde ${price.minimum_quantity} ${product.unit}` : 'Pricing'}</p></div><Button size="sm" variant={inCart ? 'outline' : 'default'} disabled={busy || !price} onClick={() => void addProduct(product)} className={inCart ? 'shrink-0' : 'shrink-0 bg-[#075fe4] text-white hover:bg-[#054fbd]'}>{busy ? <LoaderCircle className="size-4 animate-spin" /> : inCart ? <Check className="size-4" /> : <Plus className="size-4" />}<span className="hidden sm:inline">{inCart ? 'Agregar otro' : 'Agregar'}</span></Button></li>; })}</ul>}</div>}
            </section>
            <aside className="hidden min-h-[calc(100vh-6.5rem)] overflow-hidden rounded-xl border border-slate-200 bg-white lg:block">{cart}</aside>
        </div>}
        {!receipt && <div className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 p-3 backdrop-blur lg:hidden"><Button className="h-12 w-full justify-between bg-[#075fe4] px-4 text-white hover:bg-[#054fbd]" onClick={() => setMobileCartOpen(true)}><span className="flex items-center gap-2"><ShoppingBag className="size-4" /> Ver venta <span className="rounded-full bg-white/20 px-2 py-0.5 text-xs">{itemCount}</span></span><span className="font-semibold">{money(total)}<ChevronDown className="ml-2 inline size-4" /></span></Button></div>}
        <Sheet open={mobileCartOpen} onOpenChange={setMobileCartOpen}><SheetContent side="bottom" className="h-[92dvh] rounded-t-2xl p-0 lg:hidden"><SheetHeader className="sr-only"><SheetTitle>Venta actual</SheetTitle><SheetDescription>Productos, cliente y total de la venta</SheetDescription></SheetHeader>{cart}</SheetContent></Sheet>
        {!cashSession && !checkingSession && !receipt && <div className="fixed bottom-16 left-3 right-3 z-20 flex items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-900 shadow-sm lg:bottom-4 lg:left-auto lg:right-4 lg:w-auto"><span>No hay turno abierto. Debes abrir Caja antes de vender.</span><Button size="sm" variant="outline" onClick={onOpenCash} className="shrink-0 border-amber-300 bg-white">Abrir Caja</Button></div>}
    </div>;
}

function ReceiptRow({ label, value, strong = false }: { label: string; value: string; strong?: boolean }) { return <div className={`flex justify-between gap-4 ${strong ? 'border-t border-slate-100 pt-2 text-base font-semibold' : 'text-slate-600'}`}><dt>{label}</dt><dd className="text-[#142640]">{value}</dd></div>; }
