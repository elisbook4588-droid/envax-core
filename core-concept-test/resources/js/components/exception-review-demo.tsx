import { useEffect, useMemo, useState } from 'react';
import { AlertCircle, AlertTriangle, ArrowLeft, Check, ClipboardCheck, CloudOff, LoaderCircle, MapPin, RotateCcw, Wifi } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';

type ExceptionStatus = 'pending_review' | 'recount_requested' | 'approved';
type FilterStatus = 'Todos' | ExceptionStatus;
type ApiError = { status: number; message: string; code?: string };

type PendingLine = {
    product_id: number; sku: string; name: string; uom: string; location: string;
    expected: number; system_quantity: number; observed: number; counted_quantity: number; difference: number;
};
type PendingCount = { id: number; status: ExceptionStatus; created_at: string | null; lines: PendingLine[] };
type InventoryException = PendingLine & { id: string; countId: number; status: ExceptionStatus; createdAt: string | null };

const demoExceptions: InventoryException[] = [
    { id: 'DEMO-1042', countId: 0, product_id: 0, sku: 'TAL-13-PRO', name: 'Taladro percutor 13 mm', uom: 'UN', location: 'A-04', expected: 18, system_quantity: 18, observed: 16, counted_quantity: 16, difference: -2, status: 'pending_review', createdAt: null },
    { id: 'DEMO-1041', countId: 0, product_id: 0, sku: 'LLV-12-STD', name: 'Juego de llaves combinadas', uom: 'UN', location: 'B-12', expected: 12, system_quantity: 12, observed: 0, counted_quantity: 0, difference: -12, status: 'pending_review', createdAt: null },
    { id: 'DEMO-1040', countId: 0, product_id: 0, sku: 'CIN-05-STD', name: 'Cinta métrica 5 m', uom: 'UN', location: 'M-02', expected: 41, system_quantity: 41, observed: 42, counted_quantity: 42, difference: 1, status: 'recount_requested', createdAt: null },
];

async function apiRequest<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch(path, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers }, ...options });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const messages: Record<number, string> = { 401: 'La sesión no está autenticada. Iniciá sesión para revisar Warehouse.', 403: 'Tu usuario no tiene contexto o permiso para consultar o revisar conteos.', 409: 'El conteo cambió o la operación ya fue procesada. Actualizá la bandeja.' };
        throw { status: response.status, code: body.error, message: messages[response.status] ?? body.message ?? 'Warehouse rechazó la operación.' } satisfies ApiError;
    }
    return body as T;
}

function idempotencyKey(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') return crypto.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
        const random = Math.random() * 16 | 0;
        const value = character === 'x' ? random : (random & 0x3 | 0x8);
        return value.toString(16);
    });
}

function flattenCounts(counts: PendingCount[]): InventoryException[] {
    return counts.flatMap((count) => count.lines.filter((line) => line.difference !== 0).map((line) => ({ ...line, id: `${count.id}:${line.product_id}:${line.location}`, countId: count.id, status: count.status, createdAt: count.created_at })));
}

export default function ExceptionReviewDemo({ onBack }: { onBack: () => void }) {
    const [exceptions, setExceptions] = useState<InventoryException[]>([]);
    const [mode, setMode] = useState<'loading' | 'real' | 'error' | 'demo'>('loading');
    const [error, setError] = useState<ApiError | null>(null);
    const [statusFilter, setStatusFilter] = useState<FilterStatus>('Todos');
    const [zoneFilter, setZoneFilter] = useState('Todas');
    const [selectedId, setSelectedId] = useState<string | null>(null);
    const [busyAction, setBusyAction] = useState<'recount' | 'approve' | null>(null);
    const [notice, setNotice] = useState('Cargando excepciones desde Warehouse…');

    useEffect(() => {
        let cancelled = false;
        void loadPending();
        return () => { cancelled = true; };

        async function loadPending() {
            try {
                const response = await apiRequest<{ success: boolean; counts: PendingCount[] }>('/api/v1/warehouse/counts/pending');
                if (cancelled) return;
                const loaded = flattenCounts(response.counts);
                setExceptions(loaded); setSelectedId(loaded[0]?.id ?? null); setMode('real'); setError(null);
                setNotice(loaded.length ? 'Bandeja sincronizada con Warehouse.' : 'No hay diferencias pendientes de revisión.');
            } catch (caught) {
                if (cancelled) return;
                const apiError = caught as ApiError;
                const normalized = typeof apiError.status === 'number' ? apiError : { status: 0, message: 'No se pudo conectar con Warehouse. El error no fue ocultado.' };
                setError(normalized); setMode('error'); setNotice('Warehouse no está disponible; podés continuar explícitamente en DEMO.');
            }
        }
    }, []);

    const zones = useMemo(() => ['Todas', ...new Set(exceptions.map((exception) => exception.location.split('-')[0]))], [exceptions]);
    const filteredExceptions = exceptions.filter((exception) => (statusFilter === 'Todos' || exception.status === statusFilter) && (zoneFilter === 'Todas' || exception.location.startsWith(`${zoneFilter}-`)));
    const selected = exceptions.find((exception) => exception.id === selectedId) ?? filteredExceptions[0];

    function enableDemo() {
        setMode('demo'); setError(null); setExceptions(demoExceptions); setSelectedId(demoExceptions[0].id);
        setNotice('Modo DEMO explícito: los conteos y acciones no provienen ni se guardan en Warehouse.');
    }

    async function review(action: 'recount' | 'approve') {
        if (!selected || busyAction) return;
        if (mode === 'demo') {
            const status = action === 'recount' ? 'recount_requested' : 'approved';
            setExceptions((current) => current.map((item) => item.id === selected.id ? { ...item, status } : item));
            setNotice(action === 'recount' ? 'Reconteo cambiado sólo en DEMO.' : 'Ajuste cambiado sólo en DEMO.');
            return;
        }
        setBusyAction(action); setError(null);
        try {
            const result = await apiRequest<{ status: ExceptionStatus; movement_ids?: number[] }>(`/api/v1/warehouse/counts/${selected.countId}/${action}`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': idempotencyKey() }, body: JSON.stringify({}) });
            setExceptions((current) => current.map((item) => item.countId === selected.countId ? { ...item, status: result.status } : item));
            setNotice(action === 'recount' ? `Reconteo solicitado para el conteo #${selected.countId}.` : `Ajuste aprobado para el conteo #${selected.countId}. Movimientos: ${(result.movement_ids ?? []).join(', ') || 'ninguno'}.`);
        } catch (caught) {
            const apiError = caught as ApiError;
            setError(typeof apiError.status === 'number' ? apiError : { status: 0, message: 'No se pudo conectar con Warehouse. El cambio no fue confirmado.' });
            setNotice('Warehouse no confirmó la acción. No se modificó la bandeja local.');
        } finally { setBusyAction(null); }
    }

    return <div className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8"><div className="mx-auto max-w-7xl space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3"><Button variant="ghost" className="-ml-3 text-[#075fe4] hover:bg-blue-50" onClick={onBack}><ArrowLeft className="size-4" /> Volver al resumen</Button><Badge className={`gap-1.5 border-0 ${mode === 'real' ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-50' : 'bg-amber-50 text-amber-700 hover:bg-amber-50'}`}>{mode === 'real' ? <Wifi className="size-3.5" /> : <CloudOff className="size-3.5" />} {mode === 'real' ? 'Warehouse · conectado' : mode === 'loading' ? 'Cargando…' : 'DEMO explícito'}</Badge></div>
        <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"><div><div className="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#075fe4]"><ClipboardCheck className="size-4" /> Control operativo <ModuleStatusBadge status="PARCIAL" /></div><h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">Revisión de excepciones</h1><p className="mt-1 max-w-2xl text-sm text-slate-500">Revisá diferencias antes de solicitar un reconteo o aprobar un ajuste.</p></div><div className="text-right text-sm text-slate-500"><p>Origen</p><p className="font-semibold text-[#102d58]">{mode === 'real' ? 'Warehouse autenticado' : 'Datos de demostración'}</p></div></div>
        <div role="status" className="flex items-center gap-3 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900"><Wifi className="size-4 shrink-0 text-[#075fe4]" /><span>{notice}</span></div>
        {error && <div role="alert" className="flex flex-wrap items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><AlertCircle className="size-4 shrink-0" /><span>{error.status ? `Error ${error.status}: ` : 'Error de conexión: '}{error.message}</span><Button type="button" variant="outline" size="sm" className="ml-auto border-red-200 bg-white text-red-700" onClick={enableDemo}>Continuar en DEMO</Button></div>}
        {mode === 'loading' ? <div className="rounded-xl border border-slate-200 bg-white px-5 py-16 text-center text-sm text-slate-500"><LoaderCircle className="mx-auto mb-3 size-6 animate-spin text-[#075fe4]" />Cargando bandeja…</div> : <div className="grid gap-5 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)]"><section className="rounded-xl border border-slate-200 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]"><div className="border-b border-slate-100 px-5 py-4"><div className="flex items-center justify-between gap-3"><div><h2 className="font-semibold">Excepciones recientes</h2><p className="mt-1 text-sm text-slate-500">{filteredExceptions.length} registros visibles</p></div><AlertTriangle className="size-5 text-amber-500" /></div><div className="mt-4 grid gap-2 sm:grid-cols-2"><label className="text-xs font-medium text-slate-500">Estado<select value={statusFilter} onChange={(event) => setStatusFilter(event.target.value as FilterStatus)} className="mt-1 h-10 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-[#102d58] outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100"><option value="Todos">Todos</option><option value="pending_review">Pendiente</option><option value="recount_requested">Reconteo solicitado</option><option value="approved">Ajuste aprobado</option></select></label><label className="text-xs font-medium text-slate-500">Zona<select value={zoneFilter} onChange={(event) => setZoneFilter(event.target.value)} className="mt-1 h-10 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-[#102d58] outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100">{zones.map((zone) => <option key={zone}>{zone}</option>)}</select></label></div></div><div className="divide-y divide-slate-100">{filteredExceptions.length ? filteredExceptions.map((exception) => <button type="button" key={exception.id} onClick={() => setSelectedId(exception.id)} className={`flex w-full items-start gap-3 px-5 py-4 text-left transition hover:bg-slate-50 ${selected?.id === exception.id ? 'bg-blue-50/70' : ''}`}><div className={`mt-0.5 grid size-9 shrink-0 place-items-center rounded-full ${exception.status === 'pending_review' ? 'bg-amber-50 text-amber-600' : 'bg-blue-50 text-[#075fe4]'}`}>{exception.status === 'pending_review' ? <AlertTriangle className="size-4" /> : <RotateCcw className="size-4" />}</div><div className="min-w-0 flex-1"><p className="truncate text-sm font-semibold text-slate-700">{exception.name}</p><p className="mt-1 text-xs text-slate-400">{exception.sku} · {exception.location} · conteo #{exception.countId || 'demo'}</p></div><StatusBadge status={exception.status} /></button>) : <div className="px-5 py-10 text-center text-sm text-slate-500">No hay excepciones con estos filtros.</div>}</div></section><section className="rounded-xl border border-slate-200 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]">{selected ? <><div className="border-b border-slate-100 px-5 py-4"><div className="flex flex-wrap items-start justify-between gap-3"><div><p className="text-xs font-medium uppercase tracking-wide text-slate-400">Detalle conteo #{selected.countId || 'DEMO'}</p><h2 className="mt-1 text-lg font-semibold">{selected.name}</h2><p className="mt-1 text-sm text-slate-500">{selected.sku} · {selected.uom} · ubicación {selected.location}</p></div><StatusBadge status={selected.status} /></div></div><div className="space-y-5 p-5"><div className="grid grid-cols-3 gap-3"><DetailStat label="Esperada" value={`${selected.expected} ${selected.uom}`} /><DetailStat label="Observada" value={`${selected.observed} ${selected.uom}`} /><DetailStat label="Diferencia" value={`${selected.difference > 0 ? '+' : ''}${selected.difference} ${selected.uom}`} tone="amber" /></div><div className="rounded-lg border border-slate-100 bg-[#f7f9fc] p-4 text-sm"><div className="flex items-center gap-2 text-slate-500"><MapPin className="size-4 text-[#075fe4]" /> Contexto del conteo</div><div className="mt-3 grid gap-3 sm:grid-cols-2"><p><span className="block text-xs text-slate-400">Identificador</span><span className="font-medium text-slate-700">#{selected.countId || 'DEMO'}</span></p><p><span className="block text-xs text-slate-400">Registrado</span><span className="font-medium text-slate-700">{selected.createdAt ? new Date(selected.createdAt).toLocaleString() : 'Datos demo'}</span></p></div></div><div className="grid gap-3 sm:grid-cols-2"><Button variant="outline" className="h-11 border-[#075fe4] text-[#075fe4] hover:bg-blue-50" onClick={() => void review('recount')} disabled={busyAction !== null || selected.status !== 'pending_review'}>{busyAction === 'recount' ? <LoaderCircle className="size-4 animate-spin" /> : <RotateCcw className="size-4" />} Solicitar reconteo</Button><Button className="h-11 bg-[#075fe4] text-white hover:bg-[#054fbd]" onClick={() => void review('approve')} disabled={busyAction !== null || selected.status !== 'pending_review'}>{busyAction === 'approve' ? <LoaderCircle className="size-4 animate-spin" /> : <Check className="size-4" />} Aprobar ajuste</Button></div><p className="text-xs text-slate-400">{mode === 'real' ? 'Las acciones llaman a Warehouse con idempotencia y auditoría.' : 'Estas acciones sólo cambian el estado DEMO en memoria.'}</p></div></> : <div className="p-8 text-center text-sm text-slate-500">No hay una excepción seleccionada.</div>}</section></div>}
    </div></div>;
}

function StatusBadge({ status }: { status: ExceptionStatus }) {
    const labels: Record<ExceptionStatus, string> = { pending_review: 'Pendiente', recount_requested: 'Reconteo solicitado', approved: 'Ajuste aprobado' };
    const styles: Record<ExceptionStatus, string> = { pending_review: 'bg-amber-50 text-amber-700', recount_requested: 'bg-blue-50 text-[#075fe4]', approved: 'bg-emerald-50 text-emerald-700' };
    return <Badge className={`shrink-0 border-0 text-[11px] ${styles[status]}`}>{labels[status]}</Badge>;
}

function DetailStat({ label, value, tone = 'slate' }: { label: string; value: string; tone?: 'slate' | 'amber' }) {
    return <div className={`rounded-lg p-3 ${tone === 'amber' ? 'bg-amber-50 text-amber-700' : 'bg-slate-50 text-slate-700'}`}><p className="text-xs font-medium opacity-70">{label}</p><p className="mt-1 font-semibold">{value}</p></div>;
}
