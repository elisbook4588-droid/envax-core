import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { ArrowUpRight, CircleDot, PanelsTopLeft } from 'lucide-react';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import CycleCountDemo from '@/components/cycle-count-demo';
import ExceptionReviewDemo from '@/components/exception-review-demo';
import OrderManagerDemo from '@/components/order-manager-demo';
import PointOfSale from '@/components/point-of-sale';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';
import { visibleModulesFor } from '@/lib/envax-modules';
import type { DashboardInvitation } from '@/types';

export default function Dashboard({ pendingInvitations = [] }: { pendingInvitations?: DashboardInvitation[] }) {
    const { currentTeam, auth, envaxPermissions = [] } = usePage().props;
    const visibleModules = visibleModulesFor(envaxPermissions, currentTeam?.role);
    const base = currentTeam ? `/${currentTeam.slug}` : '';
    const greeting = auth.user?.name?.trim().split(/\s+/)[0] ?? 'equipo';
    const initialView = new URLSearchParams(usePage().url.split('?')[1] ?? '').get('workspace');
    const [showInvitations, setShowInvitations] = useState(pendingInvitations.length > 0);
    const back = () => router.visit(`${base}/dashboard`, { replace: true });

    if (initialView === 'orders') return <OrderManagerDemo onBack={back} />;
    if (initialView === 'inventory') return <CycleCountDemo onBack={back} onOpenExceptions={() => router.visit(`${base}/dashboard?workspace=exceptions`)} />;
    if (initialView === 'exceptions') return <ExceptionReviewDemo onBack={back} />;

    return <>
        <Head title="Inicio" />
        <PendingInvitationsModal invitations={pendingInvitations} open={pendingInvitations.length > 0 && showInvitations} onOpenChange={setShowInvitations} />
        <main className="min-h-[calc(100vh-3rem)] bg-[#f5f7fb] px-4 py-6 text-[#142640] sm:px-6 lg:px-8">
            <div className="mx-auto max-w-7xl space-y-7">
                <section className="flex flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 lg:flex-row lg:items-center">
                    <div><div className="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-[#075fe4]"><CircleDot className="size-3.5" /> Espacio de trabajo</div><h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">Hola, {greeting}</h1><p className="mt-2 text-sm text-slate-500">{currentTeam?.name ?? 'ENVAX OS'} · Elige un área para continuar.</p></div>
                    <div className="flex flex-wrap gap-2"><Button asChild className="bg-[#075fe4] text-white hover:bg-[#054fbd]"><Link href={envaxPermissions.includes('sales.create') ? `${base}/pos` : `${base}/dashboard`}>{envaxPermissions.includes('sales.create') ? 'Abrir punto de venta' : 'Vista del espacio'}<ArrowUpRight className="ml-1 size-4" /></Link></Button>{envaxPermissions.includes('cash.sessions.view') && <Button asChild variant="outline"><Link href={`${base}/cash`}>Ir a Caja</Link></Button>}</div>
                </section>

                <section aria-labelledby="module-heading">
                    <div className="mb-4 flex flex-wrap items-end justify-between gap-3"><div><h2 id="module-heading" className="text-lg font-semibold">Áreas de ENVAX OS</h2><p className="mt-1 text-sm text-slate-500">Estado de implementación visible en cada módulo.</p></div><div className="flex items-center gap-2 text-xs text-slate-500"><PanelsTopLeft className="size-4" /> {visibleModules.length} áreas visibles para tu rol</div></div>
                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {visibleModules.filter((item) => item.key !== 'dashboard').map((item) => { const Icon = item.icon; return <Link key={item.key} href={`${base}/${item.href}`} className="group rounded-xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#075fe4] sm:p-5"><div className="flex items-start justify-between gap-3"><div className="grid size-10 place-items-center rounded-lg bg-blue-50 text-[#075fe4]"><Icon className="size-5" /></div><ModuleStatusBadge status={item.status} /></div><div className="mt-4 flex items-center justify-between gap-3"><h3 className="font-semibold">{item.title}</h3><ArrowUpRight className="size-4 text-slate-300 transition group-hover:text-[#075fe4]" /></div><p className="mt-1 text-sm leading-5 text-slate-500">{item.description}</p><p className="mt-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{item.group}</p></Link>; })}
                    </div>
                </section>
                <p className="text-xs leading-5 text-slate-400">Las cifras operativas aparecerán cuando estén conectadas a consultas verificadas. No se muestran métricas de muestra como si fueran datos del negocio.</p>
            </div>
        </main>
    </>;
}
