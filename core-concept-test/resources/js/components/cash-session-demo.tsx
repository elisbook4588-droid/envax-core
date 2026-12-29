import { useEffect, useMemo, useState } from 'react';
import {
    AlertCircle,
    ArrowDownLeft,
    ArrowLeft,
    ArrowRightLeft,
    ArrowUpRight,
    Banknote,
    Check,
    Clock3,
    FileText,
    LoaderCircle,
    Plus,
    ReceiptText,
    RefreshCw,
    ShieldCheck,
    WalletCards,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';

type ApiError = { status: number; message: string; code?: string };
type Session = {
    session_id: number;
    status: string;
    user_id: number;
    user_name: string | null;
    opening_amount: number;
    expected_amount: number;
    declared_amount?: number | null;
    difference?: number | null;
    currency: string;
    opened_at: string | null;
    closed_at?: string | null;
};
type Movement = {
    id: number;
    movement_type: 'income' | 'expense';
    amount: number | string;
    currency: string;
    description: string;
    reference_document: string | null;
    user_id: number;
    user_name: string | null;
    occurred_at: string;
};
type Expense = {
    expense_id: number;
    category: string;
    amount: number;
    currency: string;
    description: string;
    evidence: string | null;
    support_url: string | null;
    status: string;
    created_by: number;
    approved_by: number | null;
    cash_movement_id: number | null;
    created_at: string | null;
};
type CashCount = {
    id: number;
    declared_amount: number | string;
    expected_amount: number | string;
    difference: number | string;
    status: string;
    denominations:
        | Array<{ denomination: number; count: number }>
        | string
        | null;
    created_at: string;
};
type Cashier = { id: number; name: string };
type SessionDetail = {
    session: Session;
    movements: Movement[];
    expenses: Expense[];
    counts: CashCount[];
    handoffs: Array<{
        id: number;
        from_user_name: string;
        to_user_name: string;
        declared_amount: number | string;
        difference: number | string;
        status: string;
        created_at: string;
    }>;
    cashiers: Cashier[];
};
type SessionEnvelope = {
    success: true;
    actor_user_id: number;
    session: Session | null;
};
type SessionListEnvelope = { success: true; sessions: Session[] };
type SessionDetailEnvelope = { success: true } & SessionDetail;
type Tab = 'movements' | 'expenses' | 'handoff' | 'count' | 'history';
type DenominationRow = { denomination: number; label: string };

const COP_DENOMINATIONS: DenominationRow[] = [
    { denomination: 50, label: '$50' },
    { denomination: 100, label: '$100' },
    { denomination: 200, label: '$200' },
    { denomination: 500, label: '$500' },
    { denomination: 1000, label: '$1.000' },
    { denomination: 2000, label: '$2.000' },
    { denomination: 5000, label: '$5.000' },
    { denomination: 10000, label: '$10.000' },
    { denomination: 20000, label: '$20.000' },
    { denomination: 50000, label: '$50.000' },
    { denomination: 100000, label: '$100.000' },
];
const USD_DENOMINATIONS: DenominationRow[] = [
    { denomination: 0.01, label: '$0,01' },
    { denomination: 0.05, label: '$0,05' },
    { denomination: 0.1, label: '$0,10' },
    { denomination: 0.25, label: '$0,25' },
    { denomination: 0.5, label: '$0,50' },
    { denomination: 1, label: '$1' },
    { denomination: 5, label: '$5' },
    { denomination: 10, label: '$10' },
    { denomination: 20, label: '$20' },
    { denomination: 50, label: '$50' },
    { denomination: 100, label: '$100' },
];

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers({
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    });
    const token = document.querySelector<HTMLMetaElement>(
        'meta[name="csrf-token"]',
    )?.content;
    if (token) headers.set('X-CSRF-TOKEN', token);
    new Headers(options.headers).forEach((value, name) =>
        headers.set(name, value),
    );
    const response = await fetch(path, {
        credentials: 'same-origin',
        ...options,
        headers,
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw {
            status: response.status,
            code: body.error,
            message: body.message ?? 'Caja rechazó la operación.',
        } satisfies ApiError;
    }
    return body as T;
}

function idempotencyKey(prefix: string) {
    return `${prefix}-${typeof crypto.randomUUID === 'function' ? crypto.randomUUID() : Date.now()}`;
}

function money(amount: number | string, currency: string) {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency,
        maximumFractionDigits: currency === 'COP' ? 0 : 2,
    }).format(Number(amount));
}

function dateTime(value: string | null | undefined) {
    if (!value) return '—';
    return new Intl.DateTimeFormat('es-CO', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

export default function CashSessionDemo({ onBack }: { onBack: () => void }) {
    const [sessions, setSessions] = useState<Session[]>([]);
    const [detail, setDetail] = useState<SessionDetail | null>(null);
    const [session, setSession] = useState<Session | null>(null);
    const [actorUserId, setActorUserId] = useState<number | null>(null);
    const [tab, setTab] = useState<Tab>('movements');
    const [opening, setOpening] = useState('100000');
    const [incomeAmount, setIncomeAmount] = useState('');
    const [incomeDescription, setIncomeDescription] = useState('');
    const [expenseCategory, setExpenseCategory] = useState('');
    const [expenseAmount, setExpenseAmount] = useState('');
    const [expenseDescription, setExpenseDescription] = useState('');
    const [expenseEvidence, setExpenseEvidence] = useState('');
    const [expenseSupport, setExpenseSupport] = useState<File | null>(null);
    const [handoffRecipient, setHandoffRecipient] = useState('');
    const [counts, setCounts] = useState<Record<string, string>>({});
    const [notice, setNotice] = useState(
        'Consultando sesiones y movimientos de caja.',
    );
    const [error, setError] = useState<ApiError | null>(null);
    const [busy, setBusy] = useState(true);

    const denominationRows =
        session?.currency === 'USD' ? USD_DENOMINATIONS : COP_DENOMINATIONS;
    const declaredAmount = useMemo(
        () =>
            denominationRows.reduce(
                (total, row) =>
                    total +
                    row.denomination *
                        Number(counts[String(row.denomination)] || 0),
                0,
            ),
        [counts, denominationRows],
    );
    const latestCount = detail?.counts?.[0] ?? null;
    const currentOpen = session?.status === 'open';

    async function refresh(preferredSessionId?: number) {
        setBusy(true);
        setError(null);
        try {
            const [listResult, currentResult] = await Promise.all([
                request<SessionListEnvelope>('/api/v1/cash/sessions'),
                request<SessionEnvelope>('/api/v1/cash/sessions/current'),
            ]);
            setSessions(listResult.sessions);
            setActorUserId(currentResult.actor_user_id);
            const selected =
                currentResult.session ??
                listResult.sessions.find(
                    (item) => item.session_id === preferredSessionId,
                ) ??
                listResult.sessions[0] ??
                null;
            setSession(selected);
            if (selected) {
                const result = await request<SessionDetailEnvelope>(
                    `/api/v1/cash/sessions/${selected.session_id}`,
                );
                setDetail(result);
                setHandoffRecipient('');
                const pending = result.counts.find(
                    (count) => count.status === 'pending_review',
                );
                if (pending)
                    setNotice(
                        'Hay un arqueo pendiente de aprobación. Revisa la diferencia antes de cerrar.',
                    );
                else if (selected.status === 'open')
                    setNotice(
                        'Turno abierto. El saldo y el historial provienen de PostgreSQL.',
                    );
                else
                    setNotice(
                        `Turno ${selected.status}. Consulta movimientos, gastos y arqueos persistidos.`,
                    );
            } else {
                setDetail(null);
                setNotice(
                    'No hay turnos de caja. Abre uno para registrar operaciones.',
                );
            }
        } catch (caught) {
            setError(caught as ApiError);
        } finally {
            setBusy(false);
        }
    }

    useEffect(() => {
        void refresh();
    }, []);

    async function openSession() {
        setBusy(true);
        setError(null);
        try {
            await request('/api/v1/cash/sessions/open', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Idempotency-Key': idempotencyKey('cash-open'),
                },
                body: JSON.stringify({
                    opening_amount: Number(opening),
                    currency: 'COP',
                }),
            });
            setNotice('Turno abierto y guardado en PostgreSQL.');
            await refresh();
        } catch (caught) {
            setError(caught as ApiError);
            setBusy(false);
        }
    }

    async function addIncome() {
        if (!session || !incomeAmount || !incomeDescription.trim()) return;
        setBusy(true);
        setError(null);
        try {
            await request(
                `/api/v1/cash/sessions/${session.session_id}/movements`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Idempotency-Key': idempotencyKey('cash-income'),
                    },
                    body: JSON.stringify({
                        movement_type: 'income',
                        amount: Number(incomeAmount),
                        description: incomeDescription.trim(),
                        currency: session.currency,
                    }),
                },
            );
            setIncomeAmount('');
            setIncomeDescription('');
            setNotice('Ingreso confirmado y sumado al saldo esperado.');
            await refresh(session.session_id);
        } catch (caught) {
            setError(caught as ApiError);
            setBusy(false);
        }
    }

    async function requestExpense() {
        if (
            !session ||
            !expenseAmount ||
            !expenseCategory.trim() ||
            !expenseDescription.trim()
        )
            return;
        const body = new FormData();
        body.set('category', expenseCategory.trim());
        body.set('amount', expenseAmount);
        body.set('description', expenseDescription.trim());
        body.set('currency', session.currency);
        if (expenseEvidence.trim())
            body.set('evidence', expenseEvidence.trim());
        if (expenseSupport) body.set('support', expenseSupport);
        setBusy(true);
        setError(null);
        try {
            await request(
                `/api/v1/cash/sessions/${session.session_id}/expenses`,
                {
                    method: 'POST',
                    headers: {
                        'Idempotency-Key': idempotencyKey('cash-expense'),
                    },
                    body,
                },
            );
            setExpenseCategory('');
            setExpenseAmount('');
            setExpenseDescription('');
            setExpenseEvidence('');
            setExpenseSupport(null);
            setNotice(
                'Gasto enviado a aprobación. El saldo solo cambia cuando un supervisor lo aprueba.',
            );
            await refresh(session.session_id);
        } catch (caught) {
            setError(caught as ApiError);
            setBusy(false);
        }
    }

    async function approveExpense(expenseId: number) {
        if (!session) return;
        setBusy(true);
        setError(null);
        try {
            await request(`/api/v1/cash/expenses/${expenseId}/approve`, {
                method: 'POST',
                headers: {
                    'Idempotency-Key': idempotencyKey('cash-expense-approve'),
                },
            });
            setNotice('Gasto aprobado y registrado como egreso de caja.');
            await refresh(session.session_id);
        } catch (caught) {
            setError(caught as ApiError);
            setBusy(false);
        }
    }

    async function handoff() {
        if (!session || !handoffRecipient) return;
        const rows = denominationRows.map((row) => ({
            denomination: row.denomination,
            count: Number(counts[String(row.denomination)] || 0),
        }));
        setBusy(true);
        setError(null);
        try {
            await request(
                `/api/v1/cash/sessions/${session.session_id}/handoff`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Idempotency-Key': idempotencyKey('cash-handoff'),
                    },
                    body: JSON.stringify({
                        to_user_id: Number(handoffRecipient),
                        denominations: rows,
                    }),
                },
            );
            setNotice(
                'Relevo registrado con conteo. El cajero receptor queda como responsable del turno.',
            );
            setCounts({});
            await refresh(session.session_id);
        } catch (caught) {
            setError(caught as ApiError);
            setBusy(false);
        }
    }

    async function registerCount() {
        if (!session) return;
        const rows = denominationRows.map((row) => ({
            denomination: row.denomination,
            count: Number(counts[String(row.denomination)] || 0),
        }));
        setBusy(true);
        setError(null);
        try {
            await request(`/api/v1/cash/sessions/${session.session_id}/count`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Idempotency-Key': idempotencyKey('cash-count'),
                },
                body: JSON.stringify({ denominations: rows }),
            });
            setCounts({});
            setNotice(
                'Arqueo guardado. El cierre espera aprobación según la diferencia y el rol.',
            );
            await refresh(session.session_id);
        } catch (caught) {
            setError(caught as ApiError);
            setBusy(false);
        }
    }

    async function approveClose() {
        if (!session || !latestCount) return;
        setBusy(true);
        setError(null);
        try {
            await request(`/api/v1/cash/counts/${latestCount.id}/approve`, {
                method: 'POST',
                headers: { 'Idempotency-Key': idempotencyKey('cash-close') },
            });
            setNotice(
                'Cierre aprobado y registrado. El turno queda disponible en el historial.',
            );
            await refresh(session.session_id);
        } catch (caught) {
            setError(caught as ApiError);
            setBusy(false);
        }
    }

    const tabs: Array<{ id: Tab; label: string; icon: LucideIcon }> = [
        { id: 'movements', label: 'Ingresos', icon: ArrowDownLeft },
        { id: 'expenses', label: 'Gastos', icon: ReceiptText },
        { id: 'handoff', label: 'Relevo', icon: ArrowRightLeft },
        { id: 'count', label: 'Arqueo y cierre', icon: ShieldCheck },
        { id: 'history', label: 'Historial', icon: Clock3 },
    ];

    return (
        <main className="min-h-full flex-1 bg-[#f5f8fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8">
            <div className="mx-auto max-w-6xl space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Button
                            variant="ghost"
                            className="-ml-3 text-[#075fe4]"
                            onClick={onBack}
                        >
                            <ArrowLeft className="size-4" /> Volver al resumen
                        </Button>
                        <span className="hidden h-5 w-px bg-slate-200 sm:block" />
                        <span className="flex items-center gap-2 text-sm font-medium text-slate-500">
                            <Banknote className="size-4 text-emerald-600" />{' '}
                            Caja ENVAX
                            <ModuleStatusBadge status="FUNCIONAL" />
                        </span>
                    </div>
                    <Button
                        variant="outline"
                        onClick={() => void refresh(session?.session_id)}
                        disabled={busy}
                    >
                        {busy ? (
                            <LoaderCircle className="size-4 animate-spin" />
                        ) : (
                            <RefreshCw className="size-4" />
                        )}
                        Actualizar
                    </Button>
                </div>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div className="grid lg:grid-cols-[1.25fr_0.75fr]">
                        <div className="p-6 sm:p-8">
                            <div className="flex items-center gap-2 text-sm font-medium text-slate-500">
                                <span
                                    className={`size-2 rounded-full ${currentOpen ? 'bg-emerald-500' : session?.status === 'pending_review' ? 'bg-amber-500' : 'bg-slate-300'}`}
                                />
                                {busy
                                    ? 'Consultando turno'
                                    : currentOpen
                                      ? 'Turno abierto'
                                      : session?.status === 'pending_review'
                                        ? 'Cierre pendiente de revisión'
                                        : session
                                          ? 'Turno cerrado'
                                          : 'Sin turno abierto'}
                            </div>
                            <p className="mt-5 text-sm text-slate-500">
                                Saldo esperado en efectivo
                            </p>
                            <div className="mt-1 flex flex-wrap items-end gap-3">
                                <h1 className="text-4xl font-semibold tracking-tight text-[#102d58] sm:text-5xl">
                                    {session
                                        ? money(
                                              session.expected_amount,
                                              session.currency,
                                          )
                                        : money(0, 'COP')}
                                </h1>
                                {session && (
                                    <Badge className="mb-1 border-0 bg-emerald-50 text-emerald-700 hover:bg-emerald-50">
                                        {session.currency}
                                    </Badge>
                                )}
                            </div>
                            <p className="mt-3 max-w-xl text-sm text-slate-500">
                                El efectivo esperado solo cambia con operaciones
                                confirmadas en el servidor.
                            </p>
                        </div>
                        <div className="grid grid-cols-2 border-t border-slate-100 bg-[#fbfcfe] lg:grid-cols-2 lg:border-t-0 lg:border-l">
                            <Summary
                                label="Cajero responsable"
                                value={session?.user_name ?? '—'}
                            />
                            <Summary
                                label="Inicio del turno"
                                value={dateTime(session?.opened_at)}
                            />
                            <Summary
                                label="Base inicial"
                                value={
                                    session
                                        ? money(
                                              session.opening_amount,
                                              session.currency,
                                          )
                                        : '—'
                                }
                            />
                            <Summary
                                label="Estado"
                                value={session?.status ?? 'Sin turno'}
                            />
                        </div>
                    </div>
                </section>

                <div
                    role="status"
                    className="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900"
                >
                    {notice}
                </div>
                {error && (
                    <div
                        role="alert"
                        className="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                    >
                        <AlertCircle className="mt-0.5 size-4 shrink-0" />
                        <div>
                            <strong>Error {error.status}</strong>
                            <p>{error.message}</p>
                        </div>
                    </div>
                )}

                {!session && !busy && (
                    <section className="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                        <div className="flex items-start gap-4">
                            <div className="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#075fe4]">
                                <WalletCards className="size-5" />
                            </div>
                            <div className="min-w-0 flex-1">
                                <h2 className="text-lg font-semibold">
                                    Abrir turno de caja
                                </h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    Registra el efectivo de apertura. El turno y
                                    su responsable quedan guardados en
                                    PostgreSQL.
                                </p>
                                <div className="mt-5 flex max-w-lg flex-col gap-3 sm:flex-row sm:items-end">
                                    <label className="flex-1 text-sm font-medium">
                                        Base inicial (COP)
                                        <input
                                            aria-label="Base inicial en pesos colombianos"
                                            type="number"
                                            min="0"
                                            step="50"
                                            value={opening}
                                            onChange={(event) =>
                                                setOpening(event.target.value)
                                            }
                                            disabled={busy}
                                            className="mt-2 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100"
                                        />
                                    </label>
                                    <Button
                                        className="h-11 bg-[#075fe4] px-5 text-white hover:bg-[#054fbd]"
                                        onClick={() => void openSession()}
                                        disabled={busy || Number(opening) < 0}
                                    >
                                        <Plus className="size-4" /> Abrir caja
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </section>
                )}

                {session && (
                    <>
                        <nav
                            aria-label="Secciones de Caja"
                            className="flex gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1.5"
                        >
                            {tabs.map(({ id, label, icon: Icon }) => (
                                <button
                                    key={id}
                                    type="button"
                                    aria-current={
                                        tab === id ? 'page' : undefined
                                    }
                                    onClick={() => setTab(id)}
                                    className={`inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:outline-none ${tab === id ? 'bg-[#102d58] text-white' : 'text-slate-600 hover:bg-slate-50'}`}
                                >
                                    <Icon className="size-4" />
                                    {label}
                                </button>
                            ))}
                        </nav>

                        {tab === 'movements' && (
                            <section className="grid gap-5 lg:grid-cols-[0.75fr_1.25fr]">
                                <Panel
                                    title="Registrar ingreso"
                                    subtitle="Los ingresos confirmados actualizan el saldo del turno."
                                    icon={<ArrowDownLeft className="size-5" />}
                                >
                                    <Field
                                        label="Monto"
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        value={incomeAmount}
                                        onChange={setIncomeAmount}
                                        placeholder="0"
                                    />
                                    <Field
                                        label="Descripción"
                                        value={incomeDescription}
                                        onChange={setIncomeDescription}
                                        placeholder="Ej. ingreso de efectivo"
                                    />
                                    <Button
                                        className="mt-4 w-full bg-emerald-600 text-white hover:bg-emerald-700"
                                        onClick={() => void addIncome()}
                                        disabled={
                                            busy ||
                                            !currentOpen ||
                                            !incomeAmount ||
                                            !incomeDescription.trim()
                                        }
                                    >
                                        <Plus className="size-4" /> Confirmar
                                        ingreso
                                    </Button>
                                </Panel>
                                <HistoryPanel
                                    movements={detail?.movements ?? []}
                                    currency={session.currency}
                                />
                            </section>
                        )}

                        {tab === 'expenses' && (
                            <section className="grid gap-5 lg:grid-cols-[0.75fr_1.25fr]">
                                <Panel
                                    title="Solicitar gasto"
                                    subtitle="Un supervisor lo aprueba antes de registrar el egreso."
                                    icon={<ReceiptText className="size-5" />}
                                >
                                    <Field
                                        label="Categoría"
                                        value={expenseCategory}
                                        onChange={setExpenseCategory}
                                        placeholder="Transporte, insumos…"
                                        disabled={!currentOpen}
                                    />
                                    <Field
                                        label="Monto"
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        value={expenseAmount}
                                        onChange={setExpenseAmount}
                                        placeholder="0"
                                        disabled={!currentOpen}
                                    />
                                    <Field
                                        label="Descripción"
                                        value={expenseDescription}
                                        onChange={setExpenseDescription}
                                        placeholder="Motivo del gasto"
                                        disabled={!currentOpen}
                                    />
                                    <Field
                                        label="Referencia del soporte (opcional)"
                                        value={expenseEvidence}
                                        onChange={setExpenseEvidence}
                                        placeholder="Número de recibo"
                                        disabled={!currentOpen}
                                    />
                                    <label className="mt-3 block text-sm font-medium text-slate-700">
                                        Adjuntar recibo o factura{' '}
                                        <span className="font-normal text-slate-400">
                                            PDF, JPG o PNG hasta 10 MB
                                        </span>
                                        <input
                                            type="file"
                                            accept="application/pdf,image/jpeg,image/png"
                                            disabled={!currentOpen}
                                            onChange={(event) =>
                                                setExpenseSupport(
                                                    event.target.files?.[0] ??
                                                        null,
                                                )
                                            }
                                            className="mt-2 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:font-medium file:text-[#075fe4]"
                                        />
                                    </label>
                                    <Button
                                        className="mt-4 w-full bg-[#075fe4] text-white hover:bg-[#054fbd]"
                                        onClick={() => void requestExpense()}
                                        disabled={
                                            busy ||
                                            !currentOpen ||
                                            !expenseAmount ||
                                            !expenseCategory.trim() ||
                                            !expenseDescription.trim()
                                        }
                                    >
                                        <FileText className="size-4" /> Enviar a
                                        aprobación
                                    </Button>
                                </Panel>
                                <ExpensePanel
                                    expenses={detail?.expenses ?? []}
                                    currency={session.currency}
                                    actorUserId={actorUserId}
                                    onApprove={(id) => void approveExpense(id)}
                                    busy={busy}
                                />
                            </section>
                        )}

                        {tab === 'handoff' && (
                            <section className="grid gap-5 lg:grid-cols-[0.8fr_1.2fr]">
                                <Panel
                                    title="Entregar turno"
                                    subtitle="Cuenta el efectivo. La diferencia requiere permiso de supervisor."
                                    icon={<ArrowRightLeft className="size-5" />}
                                >
                                    <label className="block text-sm font-medium text-slate-700">
                                        Entregar a
                                        <select
                                            value={handoffRecipient}
                                            onChange={(event) =>
                                                setHandoffRecipient(
                                                    event.target.value,
                                                )
                                            }
                                            disabled={!currentOpen || busy}
                                            className="mt-2 h-11 w-full rounded-lg border border-slate-200 bg-white px-3 outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100"
                                        >
                                            <option value="">
                                                Selecciona el cajero
                                            </option>
                                            {(detail?.cashiers ?? [])
                                                .filter(
                                                    (cashier) =>
                                                        cashier.id !==
                                                        session.user_id,
                                                )
                                                .map((cashier) => (
                                                    <option
                                                        key={cashier.id}
                                                        value={cashier.id}
                                                    >
                                                        {cashier.name}
                                                    </option>
                                                ))}
                                        </select>
                                    </label>
                                    <DenominationGrid
                                        rows={denominationRows}
                                        values={counts}
                                        onChange={setCounts}
                                        currency={session.currency}
                                    />
                                    <div className="mt-3 flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3 text-sm">
                                        <span className="text-slate-500">
                                            Total contado
                                        </span>
                                        <strong>
                                            {money(
                                                declaredAmount,
                                                session.currency,
                                            )}
                                        </strong>
                                    </div>
                                    <Button
                                        className="mt-4 w-full bg-[#075fe4] text-white hover:bg-[#054fbd]"
                                        onClick={() => void handoff()}
                                        disabled={
                                            busy ||
                                            !currentOpen ||
                                            !handoffRecipient ||
                                            declaredAmount <= 0
                                        }
                                    >
                                        <ArrowRightLeft className="size-4" />{' '}
                                        Registrar relevo
                                    </Button>
                                </Panel>
                                <HandoffPanel
                                    handoffs={detail?.handoffs ?? []}
                                    currency={session.currency}
                                />
                            </section>
                        )}

                        {tab === 'count' && (
                            <section className="grid gap-5 lg:grid-cols-[0.8fr_1.2fr]">
                                <Panel
                                    title="Arqueo por denominaciones"
                                    subtitle="La API calcula el total y lo compara con el saldo esperado."
                                    icon={<ShieldCheck className="size-5" />}
                                >
                                    <DenominationGrid
                                        rows={denominationRows}
                                        values={counts}
                                        onChange={setCounts}
                                        currency={session.currency}
                                    />
                                    <div className="mt-3 flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3 text-sm">
                                        <span className="text-slate-500">
                                            Total contado
                                        </span>
                                        <strong>
                                            {money(
                                                declaredAmount,
                                                session.currency,
                                            )}
                                        </strong>
                                    </div>
                                    <Button
                                        className="mt-4 w-full bg-[#075fe4] text-white hover:bg-[#054fbd]"
                                        onClick={() => void registerCount()}
                                        disabled={
                                            busy ||
                                            !currentOpen ||
                                            declaredAmount <= 0
                                        }
                                    >
                                        Registrar arqueo
                                    </Button>
                                    {latestCount && (
                                        <div className="mt-4 rounded-lg border border-slate-200 p-4 text-sm">
                                            <div className="flex justify-between gap-3">
                                                <span className="text-slate-500">
                                                    Último arqueo
                                                </span>
                                                <Badge variant="outline">
                                                    {latestCount.status}
                                                </Badge>
                                            </div>
                                            <div className="mt-2 flex justify-between">
                                                <span>Esperado</span>
                                                <strong>
                                                    {money(
                                                        latestCount.expected_amount,
                                                        session.currency,
                                                    )}
                                                </strong>
                                            </div>
                                            <div className="mt-1 flex justify-between">
                                                <span>Declarado</span>
                                                <strong>
                                                    {money(
                                                        latestCount.declared_amount,
                                                        session.currency,
                                                    )}
                                                </strong>
                                            </div>
                                            <div className="mt-1 flex justify-between">
                                                <span>Diferencia</span>
                                                <strong
                                                    className={
                                                        Number(
                                                            latestCount.difference,
                                                        ) === 0
                                                            ? 'text-emerald-700'
                                                            : 'text-amber-700'
                                                    }
                                                >
                                                    {money(
                                                        latestCount.difference,
                                                        session.currency,
                                                    )}
                                                </strong>
                                            </div>
                                            {latestCount.status ===
                                                'pending_review' && (
                                                <Button
                                                    className="mt-4 w-full"
                                                    onClick={() =>
                                                        void approveClose()
                                                    }
                                                    disabled={busy}
                                                >
                                                    <Check className="size-4" />{' '}
                                                    Aprobar y cerrar turno
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </Panel>
                                <CountPanel
                                    counts={detail?.counts ?? []}
                                    currency={session.currency}
                                />
                            </section>
                        )}

                        {tab === 'history' && (
                            <section className="space-y-5">
                                <section className="rounded-2xl border border-slate-200 bg-white p-5">
                                    <div className="mb-4 flex items-center gap-3">
                                        <Clock3 className="size-5 text-[#075fe4]" />
                                        <div>
                                            <h2 className="font-semibold">
                                                Turnos guardados
                                            </h2>
                                            <p className="text-sm text-slate-500">
                                                Elige un turno para revisar sus
                                                operaciones y comprobantes.
                                            </p>
                                        </div>
                                    </div>
                                    <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                        {sessions.map((item) => (
                                            <button
                                                key={item.session_id}
                                                type="button"
                                                onClick={() =>
                                                    void refresh(
                                                        item.session_id,
                                                    )
                                                }
                                                className={`rounded-xl border p-4 text-left transition-colors hover:border-blue-300 focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:outline-none ${item.session_id === session.session_id ? 'border-[#075fe4] bg-blue-50/50' : 'border-slate-200 bg-white'}`}
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <strong className="text-sm">
                                                        Turno #{item.session_id}
                                                    </strong>
                                                    <Badge variant="outline">
                                                        {item.status}
                                                    </Badge>
                                                </div>
                                                <p className="mt-3 text-lg font-semibold">
                                                    {money(
                                                        item.expected_amount,
                                                        item.currency,
                                                    )}
                                                </p>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    {item.user_name ?? 'Cajero'}{' '}
                                                    · {dateTime(item.opened_at)}
                                                </p>
                                            </button>
                                        ))}
                                    </div>
                                </section>
                                <div className="grid gap-5 lg:grid-cols-2">
                                    <HistoryPanel
                                        movements={detail?.movements ?? []}
                                        currency={session.currency}
                                    />
                                    <ExpensePanel
                                        expenses={detail?.expenses ?? []}
                                        currency={session.currency}
                                        actorUserId={actorUserId}
                                        onApprove={(id) =>
                                            void approveExpense(id)
                                        }
                                        busy={busy}
                                    />
                                </div>
                            </section>
                        )}
                    </>
                )}
            </div>
        </main>
    );
}

function Summary({ label, value }: { label: string; value: string }) {
    return (
        <div className="border-b border-l border-slate-100 px-5 py-4 first:border-l-0 odd:border-l-0 lg:odd:border-l">
            <p className="text-xs font-medium text-slate-400">{label}</p>
            <p className="mt-1 truncate text-sm font-semibold text-slate-700">
                {value}
            </p>
        </div>
    );
}

function Panel({
    title,
    subtitle,
    icon,
    children,
}: {
    title: string;
    subtitle: string;
    icon: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div className="mb-5 flex items-start gap-3">
                <div className="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#075fe4]">
                    {icon}
                </div>
                <div>
                    <h2 className="font-semibold">{title}</h2>
                    <p className="mt-1 text-sm text-slate-500">{subtitle}</p>
                </div>
            </div>
            {children}
        </section>
    );
}

function Field({
    label,
    value,
    onChange,
    placeholder,
    type = 'text',
    min,
    step,
    disabled = false,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    type?: string;
    min?: string;
    step?: string;
    disabled?: boolean;
}) {
    return (
        <label className="mt-3 block text-sm font-medium text-slate-700">
            {label}
            <input
                type={type}
                min={min}
                step={step}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder={placeholder}
                disabled={disabled}
                className="mt-2 h-11 w-full rounded-lg border border-slate-200 px-3 outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50"
            />
        </label>
    );
}

function DenominationGrid({
    rows,
    values,
    onChange,
    currency,
}: {
    rows: DenominationRow[];
    values: Record<string, string>;
    onChange: (value: Record<string, string>) => void;
    currency: string;
}) {
    return (
        <div className="mt-4">
            <div className="mb-2 flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Denominación</span>
                <span>Unidades</span>
            </div>
            <div className="grid grid-cols-2 gap-x-3 gap-y-2 sm:grid-cols-3">
                {rows.map((row) => (
                    <label
                        key={row.denomination}
                        className="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/70 px-2.5 py-2 text-xs"
                    >
                        <span className="font-medium text-slate-700">
                            {row.label}
                        </span>
                        <input
                            aria-label={`Cantidad de ${row.label} ${currency}`}
                            type="number"
                            min="0"
                            step="1"
                            inputMode="numeric"
                            value={values[String(row.denomination)] ?? ''}
                            onChange={(event) =>
                                onChange({
                                    ...values,
                                    [String(row.denomination)]:
                                        event.target.value,
                                })
                            }
                            className="h-8 w-16 rounded-md border border-slate-200 bg-white px-2 text-right text-sm outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100"
                        />
                    </label>
                ))}
            </div>
        </div>
    );
}

function HistoryPanel({
    movements,
    currency,
}: {
    movements: Movement[];
    currency: string;
}) {
    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 className="font-semibold">Movimientos</h2>
                    <p className="mt-1 text-sm text-slate-500">
                        Ingresos, ventas y egresos confirmados
                    </p>
                </div>
                <Badge variant="outline">{movements.length}</Badge>
            </div>
            {movements.length ? (
                <div className="divide-y divide-slate-100">
                    {movements.map((movement) => (
                        <div
                            key={movement.id}
                            className="flex items-start gap-3 px-5 py-4"
                        >
                            <span
                                className={`mt-0.5 grid size-9 shrink-0 place-items-center rounded-full ${movement.movement_type === 'income' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}
                            >
                                {movement.movement_type === 'income' ? (
                                    <ArrowDownLeft className="size-4" />
                                ) : (
                                    <ArrowUpRight className="size-4" />
                                )}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium text-slate-700">
                                    {movement.description}
                                </p>
                                <p className="mt-1 text-xs text-slate-400">
                                    {movement.user_name ?? 'Cajero'} ·{' '}
                                    {dateTime(movement.occurred_at)}
                                </p>
                            </div>
                            <strong
                                className={`shrink-0 text-sm ${movement.movement_type === 'income' ? 'text-emerald-700' : 'text-slate-700'}`}
                            >
                                {movement.movement_type === 'income'
                                    ? '+'
                                    : '−'}
                                {money(
                                    movement.amount,
                                    movement.currency || currency,
                                )}
                            </strong>
                        </div>
                    ))}
                </div>
            ) : (
                <Empty message="Aún no hay movimientos registrados en este turno." />
            )}
        </section>
    );
}

function ExpensePanel({
    expenses,
    currency,
    actorUserId,
    onApprove,
    busy,
}: {
    expenses: Expense[];
    currency: string;
    actorUserId: number | null;
    onApprove: (id: number) => void;
    busy: boolean;
}) {
    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 className="font-semibold">Gastos y soportes</h2>
                    <p className="mt-1 text-sm text-slate-500">
                        El egreso se contabiliza al aprobarse
                    </p>
                </div>
                <Badge variant="outline">{expenses.length}</Badge>
            </div>
            {expenses.length ? (
                <div className="divide-y divide-slate-100">
                    {expenses.map((expense) => (
                        <div
                            key={expense.expense_id}
                            className="flex flex-wrap items-center gap-3 px-5 py-4"
                        >
                            <span className="grid size-9 place-items-center rounded-full bg-amber-50 text-amber-700">
                                <ReceiptText className="size-4" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium text-slate-700">
                                    {expense.category} · {expense.description}
                                </p>
                                <p className="mt-1 text-xs text-slate-400">
                                    {dateTime(expense.created_at)}{' '}
                                    {expense.evidence
                                        ? `· ${expense.evidence}`
                                        : ''}
                                </p>
                            </div>
                            <strong className="text-sm text-slate-700">
                                {money(
                                    expense.amount,
                                    expense.currency || currency,
                                )}
                            </strong>
                            <Badge variant="outline">{expense.status}</Badge>
                            {expense.support_url && (
                                <a
                                    href={expense.support_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-[#075fe4] hover:bg-blue-50"
                                >
                                    <FileText className="size-3.5" /> Soporte
                                </a>
                            )}
                            {expense.status === 'pending_review' &&
                                actorUserId !== expense.created_by && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        disabled={busy}
                                        onClick={() =>
                                            onApprove(expense.expense_id)
                                        }
                                    >
                                        <Check className="size-3.5" /> Aprobar
                                    </Button>
                                )}
                        </div>
                    ))}
                </div>
            ) : (
                <Empty message="No hay gastos para este turno." />
            )}
        </section>
    );
}

function HandoffPanel({
    handoffs,
    currency,
}: {
    handoffs: SessionDetail['handoffs'];
    currency: string;
}) {
    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div className="border-b border-slate-100 px-5 py-4">
                <h2 className="font-semibold">Relevos del turno</h2>
                <p className="mt-1 text-sm text-slate-500">
                    Cada entrega conserva quién dio y recibió el efectivo
                    contado.
                </p>
            </div>
            {handoffs.length ? (
                <div className="divide-y divide-slate-100">
                    {handoffs.map((handoff) => (
                        <div
                            key={handoff.id}
                            className="flex items-start gap-3 px-5 py-4"
                        >
                            <span className="grid size-9 shrink-0 place-items-center rounded-full bg-blue-50 text-[#075fe4]">
                                <ArrowRightLeft className="size-4" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-medium text-slate-700">
                                    {handoff.from_user_name} entregó a{' '}
                                    {handoff.to_user_name}
                                </p>
                                <p className="mt-1 text-xs text-slate-400">
                                    {dateTime(handoff.created_at)} ·{' '}
                                    {handoff.status}
                                </p>
                            </div>
                            <strong className="text-sm">
                                {money(handoff.declared_amount, currency)}
                            </strong>
                        </div>
                    ))}
                </div>
            ) : (
                <Empty message="Todavía no se ha realizado un relevo." />
            )}
        </section>
    );
}

function CountPanel({
    counts,
    currency,
}: {
    counts: CashCount[];
    currency: string;
}) {
    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div className="border-b border-slate-100 px-5 py-4">
                <h2 className="font-semibold">Arqueos registrados</h2>
                <p className="mt-1 text-sm text-slate-500">
                    Conteo, diferencia y estado de autorización
                </p>
            </div>
            {counts.length ? (
                <div className="divide-y divide-slate-100">
                    {counts.map((count) => (
                        <div key={count.id} className="px-5 py-4">
                            <div className="flex items-center justify-between gap-3">
                                <strong className="text-sm">
                                    Arqueo #{count.id}
                                </strong>
                                <Badge variant="outline">{count.status}</Badge>
                            </div>
                            <div className="mt-3 grid grid-cols-3 gap-3 text-xs">
                                <div>
                                    <span className="text-slate-400">
                                        Esperado
                                    </span>
                                    <p className="mt-1 font-semibold text-slate-700">
                                        {money(count.expected_amount, currency)}
                                    </p>
                                </div>
                                <div>
                                    <span className="text-slate-400">
                                        Contado
                                    </span>
                                    <p className="mt-1 font-semibold text-slate-700">
                                        {money(count.declared_amount, currency)}
                                    </p>
                                </div>
                                <div>
                                    <span className="text-slate-400">
                                        Diferencia
                                    </span>
                                    <p className="mt-1 font-semibold text-amber-700">
                                        {money(count.difference, currency)}
                                    </p>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <Empty message="No hay arqueos registrados." />
            )}
        </section>
    );
}

function Empty({ message }: { message: string }) {
    return (
        <div className="px-5 py-9 text-center text-sm text-slate-500">
            {message}
        </div>
    );
}
