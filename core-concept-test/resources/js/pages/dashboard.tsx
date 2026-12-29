import { Head, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import {
    AlertTriangle,
    ArrowUpRight,
    Banknote,
    Boxes,
    CheckCircle2,
    ChevronDown,
    ClipboardList,
    Clock3,
    MapPin,
    MoreHorizontal,
    Plus,
    ScanLine,
    Search,
    ShoppingCart,
    Users,
    Wifi,
} from 'lucide-react';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import CycleCountDemo from '@/components/cycle-count-demo';
import ExceptionReviewDemo from '@/components/exception-review-demo';
import OrderManagerDemo from '@/components/order-manager-demo';
import PointOfSale from '@/components/point-of-sale';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { DashboardInvitation } from '@/types';

type Props = {
    pendingInvitations?: DashboardInvitation[];
};

export default function Dashboard({ pendingInvitations = [] }: Props) {
    const page = usePage();
    const [showCycleCount, setShowCycleCount] = useState(false);
    const [showExceptions, setShowExceptions] = useState(false);
    const [showOrders, setShowOrders] = useState(false);
    const [showPos, setShowPos] = useState(false);
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );
    const [demoNotice, setDemoNotice] = useState(
        'Vista de demostración: los datos todavía no están conectados al dominio Warehouse.',
    );

    return (
        <>
            <Head title="Inventario Micro" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />
            {showPos ? (
                <PointOfSale
                    onBack={() => setShowPos(false)}
                    onOpenCash={() => {
                        const currentTeam = page.props.currentTeam;
                        if (currentTeam) router.visit(`/${currentTeam.slug}/cash`);
                    }}
                />
            ) : showOrders ? (
                <OrderManagerDemo onBack={() => setShowOrders(false)} />
            ) : showExceptions ? (
                <ExceptionReviewDemo onBack={() => setShowExceptions(false)} />
            ) : showCycleCount ? (
                <CycleCountDemo
                    onBack={() => setShowCycleCount(false)}
                    onOpenExceptions={() => setShowExceptions(true)}
                />
            ) : <div className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8">
                <div className="mx-auto max-w-7xl space-y-6">
                    <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                        <div>
                            <div className="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#075fe4]">
                                <span className="size-2 rounded-full bg-[#075fe4]" />
                                Inventario Micro
                            </div>
                            <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                Buenos días, equipo
                            </h1>
                            <p className="mt-1 max-w-xl text-sm text-slate-500">
                                Coordiná el inventario físico sin perder el control de las diferencias.
                            </p>
                        </div>
                        <div className="flex items-center gap-2">
                            <Button
                                className="bg-[#075fe4] text-white hover:bg-[#054fbd]"
                                onClick={() => setShowPos(true)}
                            >
                                <ShoppingCart className="size-4" />
                                Punto de venta
                            </Button>
                            <Button
                                variant="outline"
                                className="border-slate-200 bg-white text-[#102d58] hover:bg-slate-50"
                                onClick={() => {
                                    const currentTeam = page.props.currentTeam;
                                    if (currentTeam) router.visit(`/${currentTeam.slug}/products`);
                                }}
                            >
                                <Boxes className="size-4 text-[#075fe4]" />
                                Productos
                            </Button>
                            <Button
                                variant="outline"
                                className="border-slate-200 bg-white text-[#102d58] hover:bg-slate-50"
                                onClick={() => {
                                    const currentTeam = page.props.currentTeam;
                                    if (currentTeam) {
                                        router.visit(`/${currentTeam.slug}/cash`);
                                    }
                                }}
                            >
                                <Banknote className="size-4 text-[#075fe4]" />
                                Arqueo de caja
                            </Button>
                            <Button
                                variant="outline"
                                className="border-slate-200 bg-white text-[#102d58] hover:bg-slate-50"
                                onClick={() => setShowOrders(true)}
                            >
                                <ClipboardList className="size-4 text-[#075fe4]" />
                                Nuevo pedido
                            </Button>
                            <Button
                                variant="outline"
                                className="border-slate-200 bg-white text-[#102d58] hover:bg-slate-50"
                                onClick={() =>
                                    setDemoNotice('El selector de sede es visual por ahora.')
                                }
                            >
                                <MapPin className="size-4 text-[#075fe4]" />
                                Sede Centro
                                <ChevronDown className="size-4 text-slate-400" />
                            </Button>
                            <Button
                                className="bg-[#075fe4] text-white hover:bg-[#054fbd]"
                                onClick={() => setShowCycleCount(true)}
                            >
                                <Plus className="size-4" />
                                Nueva sesión
                            </Button>
                        </div>
                    </div>

                    <div
                        role="status"
                        className="flex flex-col gap-2 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div className="flex items-center gap-2">
                            <Wifi className="size-4 text-[#075fe4]" />
                            <span>{demoNotice}</span>
                        </div>
                        <span className="font-medium text-[#075fe4]">DEMO UI</span>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <MetricCard
                            icon={<ClipboardList className="size-5" />}
                            label="Sesión activa"
                            value="01"
                            detail="Inventario general · 68%"
                            tone="blue"
                        />
                        <MetricCard
                            icon={<Boxes className="size-5" />}
                            label="Productos contados"
                            value="1.248"
                            detail="+12,4% frente a ayer"
                            tone="green"
                        />
                        <MetricCard
                            icon={<AlertTriangle className="size-5" />}
                            label="Diferencias"
                            value="24"
                            detail="8 requieren revisión"
                            tone="amber"
                        />
                        <MetricCard
                            icon={<Users className="size-5" />}
                            label="Auxiliares activos"
                            value="05"
                            detail="3 en conteo ahora"
                            tone="slate"
                        />
                    </div>

                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(320px,0.65fr)]">
                        <section className="rounded-xl border border-slate-200 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]">
                            <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 className="font-semibold">Sesión de inventario</h2>
                                    <p className="mt-1 text-sm text-slate-500">
                                        Progreso por zona y responsable
                                    </p>
                                </div>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="w-fit text-[#075fe4] hover:bg-blue-50"
                                    onClick={() =>
                                        setDemoNotice('La vista detallada estará disponible en la ruta de sesiones.')
                                    }
                                >
                                    Ver sesión
                                    <ArrowUpRight className="size-4" />
                                </Button>
                            </div>
                            <div className="space-y-5 p-5">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div className="flex items-center gap-3">
                                        <div className="grid size-11 place-items-center rounded-lg bg-blue-50 text-[#075fe4]">
                                            <ClipboardList className="size-5" />
                                        </div>
                                        <div>
                                            <p className="font-medium">Inventario general — noviembre</p>
                                            <p className="text-sm text-slate-500">Almacén central · 04 nov 2026</p>
                                        </div>
                                    </div>
                                    <Badge className="border-0 bg-emerald-50 text-emerald-700 hover:bg-emerald-50">
                                        En progreso
                                    </Badge>
                                </div>
                                <div>
                                    <div className="mb-2 flex items-center justify-between text-sm">
                                        <span className="text-slate-500">Avance total</span>
                                        <span className="font-semibold text-[#102d58]">68%</span>
                                    </div>
                                    <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div className="h-full w-[68%] rounded-full bg-[#075fe4]" />
                                    </div>
                                </div>
                                <div className="divide-y divide-slate-100">
                                    <ProgressRow label="Piso de ventas" owner="Laura M." progress="92%" tone="bg-emerald-500" />
                                    <ProgressRow label="Mezzanina" owner="Carlos R." progress="71%" tone="bg-[#075fe4]" />
                                    <ProgressRow label="Bodega principal" owner="Equipo 3" progress="44%" tone="bg-amber-500" />
                                </div>
                            </div>
                        </section>

                        <section className="rounded-xl border border-slate-200 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]">
                            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                                <div>
                                    <h2 className="font-semibold">Requieren atención</h2>
                                    <p className="mt-1 text-sm text-slate-500">Excepciones recientes</p>
                                </div>
                                <Button variant="ghost" size="icon" aria-label="Más opciones">
                                    <MoreHorizontal className="size-5 text-slate-400" />
                                </Button>
                            </div>
                            <div className="space-y-1 p-3">
                                <ExceptionRow
                                    title="Diferencia en taladro 13 mm"
                                    detail="Piso de ventas · hace 8 min"
                                    tone="amber"
                                />
                                <ExceptionRow
                                    title="Producto no encontrado"
                                    detail="Bodega principal · hace 24 min"
                                    tone="red"
                                />
                                <ExceptionRow
                                    title="Reconteo solicitado"
                                    detail="Mezzanina · hace 41 min"
                                    tone="blue"
                                />
                            </div>
                            <div className="border-t border-slate-100 px-5 py-4">
                                <button
                                    type="button"
                                    className="flex w-full items-center justify-center gap-2 text-sm font-semibold text-[#075fe4] transition hover:text-[#054fbd]"
                                    onClick={() => setShowExceptions(true)}
                                >
                                    Ver todas las excepciones
                                    <ArrowUpRight className="size-4" />
                                </button>
                            </div>
                        </section>
                    </div>

                    <section className="rounded-xl border border-slate-200 bg-white shadow-[0_8px_30px_rgba(16,45,88,0.04)]">
                        <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 className="font-semibold">Actividad reciente</h2>
                                <p className="mt-1 text-sm text-slate-500">Trazabilidad visual de la operación</p>
                            </div>
                            <div className="relative w-full sm:w-64">
                                <Search className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    aria-label="Buscar actividad"
                                    placeholder="Buscar actividad"
                                    className="h-9 w-full rounded-md border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100"
                                />
                            </div>
                        </div>
                        <div className="divide-y divide-slate-100">
                            <ActivityRow icon={<CheckCircle2 />} title="Laura M. completó Piso de ventas" time="Hace 8 min" status="Completado" />
                            <ActivityRow icon={<ScanLine />} title="Carlos R. registró 184 productos" time="Hace 24 min" status="Sincronizado" />
                            <ActivityRow icon={<Clock3 />} title="Equipo 3 tiene una tarea pendiente" time="Hace 41 min" status="Pendiente" />
                        </div>
                    </section>
                </div>
            </div>}
        </>
    );
}

function MetricCard({
    icon,
    label,
    value,
    detail,
    tone,
}: {
    icon: ReactNode;
    label: string;
    value: string;
    detail: string;
    tone: 'blue' | 'green' | 'amber' | 'slate';
}) {
    const tones = {
        blue: 'bg-blue-50 text-[#075fe4]',
        green: 'bg-emerald-50 text-emerald-600',
        amber: 'bg-amber-50 text-amber-600',
        slate: 'bg-slate-100 text-slate-600',
    };

    return (
        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_8px_30px_rgba(16,45,88,0.04)]">
            <div className="flex items-start justify-between">
                <div className={`grid size-10 place-items-center rounded-lg ${tones[tone]}`}>{icon}</div>
                <ArrowUpRight className="size-4 text-slate-300" />
            </div>
            <p className="mt-4 text-sm text-slate-500">{label}</p>
            <p className="mt-1 text-2xl font-semibold tracking-tight text-[#102d58]">{value}</p>
            <p className="mt-1 text-xs text-slate-400">{detail}</p>
        </div>
    );
}

function ProgressRow({
    label,
    owner,
    progress,
    tone,
}: {
    label: string;
    owner: string;
    progress: string;
    tone: string;
}) {
    return (
        <div className="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
            <div className="min-w-0 flex-1">
                <div className="flex justify-between gap-3 text-sm">
                    <span className="truncate font-medium text-slate-700">{label}</span>
                    <span className="font-semibold text-slate-600">{progress}</span>
                </div>
                <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                    <div className={`h-full rounded-full ${tone}`} style={{ width: progress }} />
                </div>
            </div>
            <span className="hidden text-xs text-slate-400 sm:block">{owner}</span>
        </div>
    );
}

function ExceptionRow({
    title,
    detail,
    tone,
}: {
    title: string;
    detail: string;
    tone: 'amber' | 'red' | 'blue';
}) {
    const tones = {
        amber: 'bg-amber-50 text-amber-600',
        red: 'bg-red-50 text-red-600',
        blue: 'bg-blue-50 text-[#075fe4]',
    };

    return (
        <div className="flex items-start gap-3 rounded-lg px-2 py-3 transition hover:bg-slate-50">
            <span className={`mt-0.5 size-2 rounded-full ${tones[tone].split(' ')[0]}`} />
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium text-slate-700">{title}</p>
                <p className="mt-1 text-xs text-slate-400">{detail}</p>
            </div>
            <ArrowUpRight className={`size-4 ${tones[tone].split(' ')[1]}`} />
        </div>
    );
}

function ActivityRow({
    icon,
    title,
    time,
    status,
}: {
    icon: ReactNode;
    title: string;
    time: string;
    status: string;
}) {
    return (
        <div className="flex items-center gap-3 px-5 py-4">
            <div className="grid size-9 place-items-center rounded-full bg-slate-50 text-[#075fe4] [&>svg]:size-4">
                {icon}
            </div>
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium text-slate-700">{title}</p>
                <p className="mt-1 text-xs text-slate-400">{time}</p>
            </div>
            <span className="hidden rounded-full bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500 sm:inline-flex">
                {status}
            </span>
        </div>
    );
}

Dashboard.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});
