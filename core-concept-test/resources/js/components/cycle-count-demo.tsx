import { useEffect, useMemo, useState } from 'react';
import { AlertCircle, ArrowLeft, Check, ClipboardCheck, CloudOff, Clock3, LoaderCircle, MapPin, PackageCheck, Plus, ListChecks, RefreshCw, Search, Wifi, X } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';

type RecentCount = { product: string; sku: string; quantity: number; difference: number; time: string; status: 'Guardado' | 'Excepción' | 'Pendiente offline' };
type Product = { id: number; sku: string; name: string; uom: string };
type Balance = { location: string; quantity_on_hand: number; available: number };
type ApiError = { status: number; message: string; code?: string };
type OutboxStatus = 'pending' | 'synced' | 'failed';
type OutboxItem = {
    local_id: string;
    device_id: string;
    idempotency_key: string;
    product_id: number;
    sku: string;
    location: string;
    counted_quantity: number;
    observed_server_quantity: number;
    captured_at: string;
    status: OutboxStatus;
    error_message?: string;
};
type PendingCandidate = Omit<OutboxItem, 'local_id' | 'status'>;

const OUTBOX_KEY = 'holamigo.warehouse.cycle-count-outbox';
const OUTBOX_VERSION = 1;

const initialRecentCounts: RecentCount[] = [];
const demoProduct: Product = { id: 0, sku: 'DEMO-SKU', name: 'Producto de demostración', uom: 'UN' };
const demoBalance: Balance = { location: 'A-04', quantity_on_hand: 18, available: 18 };

function readOutbox(): OutboxItem[] {
    try {
        const raw = window.localStorage.getItem(OUTBOX_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw) as { version?: number; items?: OutboxItem[] };
        return parsed.version === OUTBOX_VERSION && Array.isArray(parsed.items) ? parsed.items : [];
    } catch {
        return [];
    }
}

function writeOutbox(items: OutboxItem[]) {
    window.localStorage.setItem(OUTBOX_KEY, JSON.stringify({ version: OUTBOX_VERSION, items }));
}

function deviceId(): string {
    const key = 'holamigo.warehouse.device_id';
    const existing = window.localStorage.getItem(key);
    if (existing) return existing;
    const created = typeof crypto.randomUUID === 'function' ? crypto.randomUUID() : `web-${Date.now()}-${Math.random().toString(16).slice(2)}`;
    window.localStorage.setItem(key, created);
    return created;
}

async function apiRequest<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch(path, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers }, ...options });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const messages: Record<number, string> = { 401: 'La sesión no está autenticada. Iniciá sesión para usar Warehouse.', 403: 'Tu usuario no tiene sede activa, membresía o permiso para esta operación.', 409: 'La operación ya fue registrada con otra carga. Revisá el conteo antes de reintentar.' };
        throw { status: response.status, code: body.error, message: messages[response.status] ?? body.message ?? 'Warehouse rechazó la operación.' } satisfies ApiError;
    }
    return body as T;
}

export default function CycleCountDemo({ onBack, onOpenExceptions }: { onBack: () => void; onOpenExceptions: () => void }) {
    const [sku, setSku] = useState('');
    const [location, setLocation] = useState('A-04');
    const [product, setProduct] = useState<Product | null>(null);
    const [balance, setBalance] = useState<Balance | null>(null);
    const [quantity, setQuantity] = useState('');
    const [recentCounts, setRecentCounts] = useState(initialRecentCounts);
    const [notice, setNotice] = useState('Buscá un SKU para consultar el saldo real de Warehouse.');
    const [error, setError] = useState<ApiError | null>(null);
    const [searching, setSearching] = useState(false);
    const [saving, setSaving] = useState(false);
    const [syncing, setSyncing] = useState(false);
    const [outbox, setOutbox] = useState<OutboxItem[]>([]);
    const [pendingCandidate, setPendingCandidate] = useState<PendingCandidate | null>(null);
    const [demoMode, setDemoMode] = useState(false);
    const expected = balance?.quantity_on_hand ?? 0;
    const observed = Number(quantity) || 0;
    const difference = observed - expected;
    const differenceLabel = difference === 0 ? 'Sin diferencia' : `${difference > 0 ? '+' : ''}${difference} unidades`;
    const differenceTone = difference === 0 ? 'text-emerald-700 bg-emerald-50' : 'text-amber-700 bg-amber-50';
    const canSave = Boolean(product && balance && quantity.trim() !== '' && observed >= 0) && !saving;
    const sessionProgress = useMemo(() => Math.min(100, 68 + recentCounts.length), [recentCounts.length]);
    const pendingItems = outbox.filter((item) => item.status !== 'synced');

    useEffect(() => { setOutbox(readOutbox()); }, []);

    async function findProduct() {
        const normalizedSku = sku.trim();
        if (!normalizedSku) { setError({ status: 422, message: 'Ingresá un SKU para buscar.' }); return; }
        setSearching(true); setError(null); setProduct(null); setBalance(null); setQuantity(''); setDemoMode(false);
        try {
            const found = await apiRequest<{ product: Product }>(`/api/v1/warehouse/products/${encodeURIComponent(normalizedSku)}`);
            const foundBalance = await apiRequest<{ balance: Balance }>(`/api/v1/warehouse/products/${found.product.id}/balance?location=${encodeURIComponent(location.trim() || 'DEFAULT')}`);
            setProduct(found.product); setBalance(foundBalance.balance); setLocation(foundBalance.balance.location); setDemoMode(false); setNotice('Producto confirmado y saldo consultado desde Warehouse.');
        } catch (caught) {
            const apiError = caught as ApiError;
            const normalized = typeof apiError.status === 'number' ? apiError : { status: 0, message: 'No se pudo conectar con Warehouse. El error no fue ocultado.' };
            setError(normalized); setNotice(normalized.status === 0 ? 'Warehouse no está disponible; podés continuar explícitamente en DEMO.' : 'Warehouse rechazó la consulta.');
        } finally { setSearching(false); }
    }

    function enableDemo() {
        setDemoMode(true); setProduct(demoProduct); setBalance(demoBalance); setSku(demoProduct.sku); setLocation(demoBalance.location); setQuantity('18'); setError(null); setNotice('Modo DEMO explícito: el producto y saldo no provienen de Warehouse.');
    }

    async function saveCount() {
        if (!canSave || !product || !balance) return;
        if (demoMode) { addRecentCount('Guardado'); setNotice('Conteo guardado localmente en modo DEMO; no se llamó al backend.'); return; }
        const key = typeof crypto.randomUUID === 'function' ? crypto.randomUUID() : `count-${Date.now()}`;
        const candidate: PendingCandidate = { device_id: deviceId(), idempotency_key: key, product_id: product.id, sku: product.sku, location: balance.location, counted_quantity: observed, observed_server_quantity: expected, captured_at: new Date().toISOString() };
        setSaving(true); setError(null);
        try {
            await apiRequest('/api/v1/warehouse/counts', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key }, body: JSON.stringify({ device_id: deviceId(), lines: [{ product_id: product.id, location: balance.location, counted_quantity: observed }] }) });
            setPendingCandidate(null); addRecentCount('Guardado'); setNotice('Conteo registrado en Warehouse y quedó pendiente de revisión.');
        } catch (caught) {
            const apiError = caught as ApiError;
            const normalized = typeof apiError.status === 'number' ? apiError : { status: 0, message: 'No se pudo conectar con Warehouse. El conteo no fue confirmado.' };
            setError(normalized); setPendingCandidate(normalized.status === 0 ? candidate : null); setNotice(normalized.status === 0 ? 'Backend no disponible. Podés conservar la observación como pendiente offline, sin ajustar stock.' : 'El backend no confirmó el conteo.');
        } finally { setSaving(false); }
    }

    function savePendingOffline() {
        if (!pendingCandidate || demoMode) return;
        const item: OutboxItem = { ...pendingCandidate, local_id: typeof crypto.randomUUID === 'function' ? crypto.randomUUID() : `outbox-${Date.now()}`, status: 'pending' };
        const current = readOutbox();
        if (current.some((existing) => existing.idempotency_key === item.idempotency_key)) {
            setPendingCandidate(null); setOutbox(current); setNotice('Esta operación ya está en la outbox; no se creó una clave duplicada.'); return;
        }
        const next = [...current, item]; writeOutbox(next); setOutbox(next); setPendingCandidate(null); addRecentCount('Pendiente offline'); setNotice('Observación guardada localmente. El stock no fue modificado; sincronizá cuando vuelva la conexión.');
    }

    async function syncPending() {
        const current = readOutbox();
        const pending = current.filter((item) => item.status !== 'synced');
        if (!pending.length) { setNotice('No hay conteos pendientes para sincronizar.'); return; }
        setSyncing(true); setError(null);
        let next = [...current];
        for (const item of pending) {
            try {
                await apiRequest('/api/v1/warehouse/counts', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': item.idempotency_key }, body: JSON.stringify({ device_id: item.device_id, lines: [{ product_id: item.product_id, location: item.location, counted_quantity: item.counted_quantity }] }) });
                next = next.map((candidate) => candidate.local_id === item.local_id ? { ...candidate, status: 'synced', error_message: undefined } : candidate);
            } catch (caught) {
                const apiError = caught as ApiError;
                const message = typeof apiError.status === 'number' && apiError.status > 0 ? `Error ${apiError.status}: ${apiError.message}` : 'Error de conexión: no se pudo sincronizar.';
                next = next.map((candidate) => candidate.local_id === item.local_id ? { ...candidate, status: 'failed', error_message: message } : candidate);
            }
            writeOutbox(next); setOutbox(next);
        }
        setSyncing(false); setNotice('Sincronización finalizada. Revisá el resultado de cada observación; los fallos permanecen guardados.');
    }

    function addRecentCount(status: RecentCount['status']) { if (!product) return; setRecentCounts((current) => [{ product: product.name, sku: product.sku, quantity: observed, difference, time: 'Ahora', status }, ...current].slice(0, 4)); }
    function markException() { if (!canSave) return; addRecentCount('Excepción'); setNotice(demoMode ? 'Excepción marcada en modo DEMO.' : 'Excepción registrada sólo en esta pantalla: todavía no existe endpoint específico.'); }

    return (
        <div className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8"><div className="mx-auto max-w-6xl space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3"><Button variant="ghost" className="-ml-3 text-[#075fe4] hover:bg-blue-50" onClick={onBack}><ArrowLeft className="size-4" /> Volver al resumen</Button><div className="flex flex-wrap items-center gap-2"><Button variant="outline" size="sm" className="border-slate-200 bg-white text-[#075fe4]" onClick={onOpenExceptions}><ListChecks className="size-4" /> Revisar excepciones</Button><Button variant="outline" size="sm" className="border-blue-200 bg-white text-[#075fe4] disabled:opacity-50" onClick={() => void syncPending()} disabled={syncing || pendingItems.length === 0}><RefreshCw className={`size-4 ${syncing ? 'animate-spin' : ''}`} /> {outbox.some((item) => item.status === 'failed') ? 'Reintentar pendientes' : 'Sincronizar pendientes'} ({pendingItems.length})</Button><Badge className={`gap-1.5 border-0 ${demoMode ? 'bg-amber-50 text-amber-700 hover:bg-amber-50' : product ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-50' : 'bg-slate-100 text-slate-600 hover:bg-slate-100'}`}>{demoMode ? <CloudOff className="size-3.5" /> : product ? <Wifi className="size-3.5" /> : <CloudOff className="size-3.5" />} {demoMode ? 'DEMO explícito' : product ? 'Warehouse · conectado' : 'Conexión pendiente'}</Badge></div></div>
            <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"><div><div className="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#075fe4]"><ClipboardCheck className="size-4" /> Conteo cíclico rápido <ModuleStatusBadge status="PARCIAL" /></div><h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">Registrar conteo</h1><p className="mt-1 text-sm text-slate-500">Confirmá la existencia física y dejá trazada cualquier diferencia.</p></div><p className="text-sm text-slate-500">Conectado a Warehouse</p></div>
            <div role="status" className="flex items-center gap-3 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900"><Wifi className="size-4 shrink-0 text-[#075fe4]" /><span>{notice}</span><span className="ml-auto hidden font-medium text-[#075fe4] sm:inline">{demoMode ? 'Solo demo' : 'Saldo del servidor'}</span></div>
            {error && <div role="alert" className="flex flex-wrap items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><AlertCircle className="size-4 shrink-0" /><span>{error.status ? `Error ${error.status}: ` : 'Error de conexión: '}{error.message}</span>{error.status === 0 && pendingCandidate && <Button type="button" variant="outline" size="sm" className="ml-auto border-blue-200 bg-white text-[#075fe4]" onClick={savePendingOffline}>Guardar pendiente offline</Button>}{error.status === 0 && <Button type="button" variant="outline" size="sm" className="border-red-200 bg-white text-red-700" onClick={enableDemo}>Continuar en DEMO</Button>}</div>}
            <div className="grid gap-5 lg:grid-cols-[minmax(0,1.05fr)_minmax(320px,0.95fr)]"><section className="rounded-xl border border-slate-200 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]">
                <div className="border-b border-slate-100 px-5 py-4"><div className="flex items-start justify-between gap-4"><div><p className="text-xs font-medium uppercase tracking-wide text-slate-400">Contexto operativo</p><h2 className="mt-1 font-semibold">Piso de ventas · Pasillo A</h2></div><div className="grid size-10 place-items-center rounded-lg bg-blue-50 text-[#075fe4]"><MapPin className="size-5" /></div></div><div className="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3"><ContextItem label="Responsable" value="Usuario autenticado" /><ContextItem label="Zona" value={location || 'Sin ubicación'} /><ContextItem label="Avance" value={`${sessionProgress}%`} /></div></div>
                <div className="space-y-5 p-5"><div><label htmlFor="sku-search" className="text-sm font-semibold text-[#102d58]">Buscar y confirmar SKU</label><div className="mt-2 flex gap-2"><input id="sku-search" value={sku} onChange={(event) => setSku(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') void findProduct(); }} placeholder="Ej. TAL-13-PRO" className="h-11 min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#075fe4] focus:ring-4 focus:ring-blue-100" /><Button type="button" className="h-11 bg-[#075fe4] text-white hover:bg-[#054fbd]" onClick={() => void findProduct()} disabled={searching}>{searching ? <LoaderCircle className="size-4 animate-spin" /> : <Search className="size-4" />} Buscar</Button></div><p className="mt-2 text-xs text-slate-400">La búsqueda usa la organización y sede de tu sesión; no se envían desde el navegador.</p></div>
                    <div><label htmlFor="location" className="text-sm font-semibold text-[#102d58]">Ubicación</label><input id="location" value={location} onChange={(event) => setLocation(event.target.value)} disabled={Boolean(product) || searching} className="mt-2 h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm outline-none focus:border-[#075fe4] focus:ring-4 focus:ring-blue-100 disabled:bg-slate-50" /></div>
                    <div className="rounded-lg border border-blue-100 bg-[#f7f9fc] p-4"><div className="flex items-start gap-3"><div className="grid size-11 shrink-0 place-items-center rounded-lg bg-white text-[#075fe4] shadow-sm"><PackageCheck className="size-5" /></div><div className="min-w-0"><p className="text-xs font-medium uppercase tracking-wide text-slate-400">Producto confirmado</p><h3 className="mt-1 truncate font-semibold">{product?.name ?? 'Todavía no seleccionado'}</h3><p className="mt-1 text-sm text-slate-500">{product ? `${product.sku} · Unidad: ${product.uom}` : 'Buscá un SKU para continuar'}</p></div></div></div>
                    <div><label htmlFor="observed-quantity" className="text-sm font-semibold text-[#102d58]">Cantidad observada</label><div className="mt-2 flex items-center gap-3"><input id="observed-quantity" type="number" min="0" inputMode="numeric" value={quantity} onChange={(event) => setQuantity(event.target.value)} disabled={!product || !balance} className="h-14 min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-4 text-2xl font-semibold text-[#102d58] outline-none transition focus:border-[#075fe4] focus:ring-4 focus:ring-blue-100 disabled:bg-slate-50" /><span className="text-sm text-slate-500">unidades</span></div></div>
                    <div className="grid grid-cols-2 gap-3"><DifferenceStat label="Esperada · servidor" value={balance ? `${expected} u.` : '—'} /><div className={`rounded-lg p-3 ${differenceTone}`}><p className="text-xs font-medium opacity-75">Diferencia</p><p className="mt-1 font-semibold">{product && balance && quantity !== '' ? differenceLabel : '—'}</p></div></div>
                    <div className="grid gap-3 sm:grid-cols-2"><Button className="h-11 bg-[#075fe4] text-white hover:bg-[#054fbd]" onClick={() => void saveCount()} disabled={!canSave}>{saving ? <LoaderCircle className="size-4 animate-spin" /> : <Check className="size-4" />} {saving ? 'Guardando…' : 'Guardar conteo'}</Button><Button variant="outline" className="h-11 border-amber-200 text-amber-700 hover:bg-amber-50" onClick={markException} disabled={!canSave}><X className="size-4" /> Marcar excepción</Button></div><p className="text-xs text-slate-400">Guardar usa POST real. Si falla por red, podés conservar la observación offline; nunca ajusta stock sin confirmación del servidor.</p>
                </div></section>
                <section className="rounded-xl border border-slate-200 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]"><div className="flex items-center justify-between border-b border-slate-100 px-5 py-4"><div><h2 className="font-semibold">Conteos recientes</h2><p className="mt-1 text-sm text-slate-500">Actividad de esta sesión</p></div><Badge variant="outline" className="border-slate-200 text-slate-500">{recentCounts.length} registros</Badge></div>{recentCounts.length ? <div className="divide-y divide-slate-100">{recentCounts.map((count, index) => <RecentCountRow key={`${count.sku}-${count.time}-${index}`} count={count} />)}</div> : <div className="px-5 py-10 text-center text-sm text-slate-400">Todavía no hay conteos en esta sesión.</div>}<div className="border-t border-slate-100 px-5 py-4 text-xs text-slate-400"><Plus className="mr-1 inline size-3.5" /> El historial local se perderá al cerrar esta demo.</div></section>
                <section className="rounded-xl border border-blue-100 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]"><div className="flex items-center justify-between border-b border-blue-50 px-5 py-4"><div><h2 className="font-semibold">Outbox de conteos reales</h2><p className="mt-1 text-sm text-slate-500">Sólo observaciones capturadas con saldo del servidor.</p></div><Badge variant="outline" className="border-blue-200 text-[#075fe4]">{pendingItems.length} pendientes</Badge></div>{outbox.length ? <div className="divide-y divide-slate-100">{outbox.map((item) => <OutboxRow key={item.local_id} item={item} />)}</div> : <div className="px-5 py-8 text-center text-sm text-slate-400">No hay observaciones offline guardadas.</div>}<div className="border-t border-blue-50 px-5 py-4 text-xs text-slate-500"><Clock3 className="mr-1 inline size-3.5" /> La sincronización es manual. No hay service worker ni background sync; Warehouse sigue siendo la autoridad.</div></section>
            </div>
        </div></div>
    );
}

function ContextItem({ label, value }: { label: string; value: string }) { return <div><p className="text-xs text-slate-400">{label}</p><p className="mt-1 truncate font-medium text-slate-700">{value}</p></div>; }
function DifferenceStat({ label, value }: { label: string; value: string }) { return <div className="rounded-lg bg-slate-50 p-3"><p className="text-xs font-medium text-slate-400">{label}</p><p className="mt-1 font-semibold text-slate-700">{value}</p></div>; }
function RecentCountRow({ count }: { count: RecentCount }) { const hasDifference = count.difference !== 0; return <div className="flex items-start gap-3 px-5 py-4"><div className={`mt-0.5 grid size-9 shrink-0 place-items-center rounded-full ${hasDifference ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600'}`}>{hasDifference ? <X className="size-4" /> : <Check className="size-4" />}</div><div className="min-w-0 flex-1"><p className="truncate text-sm font-medium text-slate-700">{count.product}</p><p className="mt-1 text-xs text-slate-400">{count.sku} · {count.time}</p></div><div className="text-right"><p className="text-sm font-semibold text-[#102d58]">{count.quantity} u.</p><p className={`mt-1 text-xs font-medium ${hasDifference ? 'text-amber-700' : 'text-emerald-700'}`}>{count.status}</p></div></div>; }
function OutboxRow({ item }: { item: OutboxItem }) { const tone = item.status === 'synced' ? 'text-emerald-700 bg-emerald-50' : item.status === 'failed' ? 'text-red-700 bg-red-50' : 'text-amber-700 bg-amber-50'; const label = item.status === 'synced' ? 'Sincronizado' : item.status === 'failed' ? 'Falló' : 'Pendiente'; return <div className="flex items-start gap-3 px-5 py-4"><div className={`mt-0.5 grid size-9 shrink-0 place-items-center rounded-full ${tone}`}>{item.status === 'synced' ? <Check className="size-4" /> : item.status === 'failed' ? <AlertCircle className="size-4" /> : <Clock3 className="size-4" />}</div><div className="min-w-0 flex-1"><p className="truncate text-sm font-medium text-slate-700">{item.sku} · {item.location}</p><p className="mt-1 text-xs text-slate-400">Observado {item.counted_quantity} · esperado {item.observed_server_quantity} · {new Date(item.captured_at).toLocaleString()}</p>{item.error_message && <p className="mt-1 text-xs text-red-700">{item.error_message}</p>}</div><span className={`rounded-full px-2 py-1 text-xs font-medium ${tone}`}>{label}</span></div>; }
