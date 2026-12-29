import { useState } from 'react';
import { AlertCircle, ArrowLeft, Banknote, Check, LoaderCircle, LockKeyhole, Plus, ReceiptText } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type ApiError = { status: number; message: string; code?: string };
type Session = { session_id: number; status: string; expected_amount: number };
type MovementResult = Session & { movement_id: number };

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch(path, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers }, ...options });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw { status: response.status, code: body.error, message: body.message ?? 'Caja rechazó la operación.' } satisfies ApiError;
    return body as T;
}

function key(prefix: string) { return typeof crypto.randomUUID === 'function' ? `${prefix}-${crypto.randomUUID()}` : `${prefix}-${Date.now()}`; }

export default function CashSessionDemo({ onBack }: { onBack: () => void }) {
    const [opening, setOpening] = useState('100');
    const [amount, setAmount] = useState('');
    const [type, setType] = useState<'income' | 'expense'>('income');
    const [description, setDescription] = useState('');
    const [declared, setDeclared] = useState('');
    const [session, setSession] = useState<Session | null>(null);
    const [countId, setCountId] = useState<number | null>(null);
    const [lastMovementId, setLastMovementId] = useState<number | null>(null);
    const [notice, setNotice] = useState('Abrí una sesión para comenzar el arqueo.');
    const [error, setError] = useState<ApiError | null>(null);
    const [busy, setBusy] = useState(false);

    async function open() {
        setBusy(true); setError(null);
        try { const result = await request<Session>('/api/v1/cash/sessions/open', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key('cash-open') }, body: JSON.stringify({ opening_amount: Number(opening) }) }); setSession(result); setDeclared(String(result.expected_amount)); setNotice('Sesión abierta en Caja. Los movimientos actualizan el esperado en el servidor.'); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    async function addMovement() {
        if (!session || !amount || !description.trim()) return;
        setBusy(true); setError(null);
        try { const result = await request<MovementResult>(`/api/v1/cash/sessions/${session.session_id}/movements`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key('cash-movement') }, body: JSON.stringify({ movement_type: type, amount: Number(amount), description }) }); setSession((current) => current ? { ...current, expected_amount: result.expected_amount } : current); setLastMovementId(result.movement_id); setAmount(''); setDescription(''); setNotice('Movimiento confirmado y sumado al esperado de caja.'); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    async function reverseLastMovement() {
        if (!lastMovementId) return;
        setBusy(true); setError(null);
        try { const result = await request<{ expected_amount: number }>(`/api/v1/cash/movements/${lastMovementId}/reverse`, { method: 'POST', headers: { Accept: 'application/json', 'Idempotency-Key': key('cash-reversal') } }); setSession((current) => current ? { ...current, expected_amount: result.expected_amount } : current); setNotice('Se creó una reversión enlazada. El movimiento original no fue editado.'); setLastMovementId(null); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    async function submitCount() {
        if (!session || declared === '') return;
        setBusy(true); setError(null);
        try { const result = await request<{ count_id: number; difference: number }>(`/api/v1/cash/sessions/${session.session_id}/count`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key('cash-count') }, body: JSON.stringify({ declared_amount: Number(declared) }) }); setCountId(result.count_id); setSession((current) => current ? { ...current, status: 'pending_review' } : current); setNotice(`Arqueo registrado. Diferencia: ${result.difference}. Revisá y aprobá según tu rol.`); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    async function approve() {
        if (!countId) return;
        setBusy(true); setError(null);
        try { await request(`/api/v1/cash/counts/${countId}/approve`, { method: 'POST', headers: { Accept: 'application/json', 'Idempotency-Key': key('cash-approve') } }); setSession((current) => current ? { ...current, status: 'closed' } : current); setNotice('Arqueo aprobado. La sesión quedó cerrada y el registro es auditable.'); }
        catch (caught) { setError(caught as ApiError); } finally { setBusy(false); }
    }

    return <div className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8"><div className="mx-auto max-w-5xl space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3"><Button variant="ghost" className="-ml-3 text-[#075fe4] hover:bg-blue-50" onClick={onBack}><ArrowLeft className="size-4" /> Volver al resumen</Button><Badge className="gap-1.5 border-0 bg-emerald-50 text-emerald-700 hover:bg-emerald-50"><Banknote className="size-3.5" /> Caja · API real</Badge></div>
        <div><div className="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#075fe4]"><Banknote className="size-4" /> Capacidades financieras</div><h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">Arqueo de caja</h1><p className="mt-1 text-sm text-slate-500">Apertura, movimientos, conteo y aprobación sin mezclar reglas con Inventario.</p></div>
        <div role="status" className="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">{notice}</div>
        {error && <div role="alert" className="flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><AlertCircle className="size-4 shrink-0" /> Error {error.status}: {error.message}</div>}
        <div className="grid gap-5 lg:grid-cols-2">
            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_8px_30px_rgba(16,45,88,0.04)]"><div className="mb-5 flex items-center gap-3"><div className="grid size-10 place-items-center rounded-lg bg-blue-50 text-[#075fe4]"><LockKeyhole className="size-5" /></div><div><h2 className="font-semibold">Sesión</h2><p className="text-sm text-slate-500">La sede y el usuario salen de tu sesión.</p></div></div><label className="text-sm font-semibold">Monto inicial<input type="number" min="0" value={opening} onChange={(event) => setOpening(event.target.value)} disabled={Boolean(session)} className="mt-2 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /></label><div className="mt-4 flex items-center justify-between rounded-lg bg-slate-50 p-4"><span className="text-sm text-slate-500">Estado</span><Badge variant="outline">{session?.status ?? 'sin abrir'}</Badge><strong>{session ? `$ ${session.expected_amount.toFixed(2)}` : '—'}</strong></div><Button className="mt-4 w-full bg-[#075fe4] text-white hover:bg-[#054fbd]" onClick={() => void open()} disabled={busy || Boolean(session)}>{busy && !session ? <LoaderCircle className="size-4 animate-spin" /> : <Plus className="size-4" />} Abrir sesión</Button></section>
            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_8px_30px_rgba(16,45,88,0.04)]"><div className="mb-5 flex items-center gap-3"><div className="grid size-10 place-items-center rounded-lg bg-emerald-50 text-emerald-600"><ReceiptText className="size-5" /></div><div><h2 className="font-semibold">Movimiento</h2><p className="text-sm text-slate-500">Entrada o salida con descripción obligatoria.</p></div></div><div className="grid grid-cols-2 gap-2"><Button variant={type === 'income' ? 'default' : 'outline'} className={type === 'income' ? 'bg-emerald-600 text-white hover:bg-emerald-700' : ''} onClick={() => setType('income')} disabled={!session}>Entrada</Button><Button variant={type === 'expense' ? 'default' : 'outline'} className={type === 'expense' ? 'bg-amber-600 text-white hover:bg-amber-700' : ''} onClick={() => setType('expense')} disabled={!session}>Salida</Button></div><input type="number" min="0" placeholder="Monto" value={amount} onChange={(event) => setAmount(event.target.value)} disabled={!session} className="mt-3 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /><input placeholder="Descripción" value={description} onChange={(event) => setDescription(event.target.value)} disabled={!session} className="mt-3 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /><div className="mt-4 grid gap-2 sm:grid-cols-2"><Button variant="outline" onClick={() => void addMovement()} disabled={busy || !session || !amount || !description.trim()}><Plus className="size-4" /> Registrar movimiento</Button><Button variant="ghost" onClick={() => void reverseLastMovement()} disabled={busy || !lastMovementId} className="text-amber-700 hover:bg-amber-50">Revertir último</Button></div></section>
            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_8px_30px_rgba(16,45,88,0.04)] lg:col-span-2"><div className="mb-5 flex items-center gap-3"><div className="grid size-10 place-items-center rounded-lg bg-amber-50 text-amber-700"><Check className="size-5" /></div><div><h2 className="font-semibold">Conteo y cierre</h2><p className="text-sm text-slate-500">El sistema compara el efectivo declarado contra el esperado.</p></div></div><div className="flex flex-col gap-3 sm:flex-row"><input type="number" min="0" placeholder="Monto contado" value={declared} onChange={(event) => setDeclared(event.target.value)} disabled={!session || session.status !== 'open'} className="h-11 flex-1 rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4]" /><Button className="bg-[#075fe4] text-white hover:bg-[#054fbd]" onClick={() => void submitCount()} disabled={busy || !session || session.status !== 'open'}>Registrar arqueo</Button><Button variant="outline" onClick={() => void approve()} disabled={busy || !countId || session?.status !== 'pending_review'}><Check className="size-4" /> Aprobar y cerrar</Button></div><p className="mt-3 text-xs text-slate-400">Una diferencia distinta de cero requiere permiso de aprobación separado. La operación es idempotente y no edita movimientos originales.</p></section>
        </div>
    </div></div>;
}
