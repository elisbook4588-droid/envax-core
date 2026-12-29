import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowUpRight, CircleHelp, LockKeyhole } from 'lucide-react';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';
import { modules } from '@/lib/envax-modules';

export default function ModuleOverview({ moduleKey }: { moduleKey: string }) {
    const { currentTeam } = usePage().props;
    const module = modules.find((item) => item.key === moduleKey) ?? modules.find((item) => item.key === 'dashboard')!;
    const base = currentTeam ? `/${currentTeam.slug}` : '';
    const destinations: Record<string, { label: string; href: string }[]> = {
        orders: [{ label: 'Abrir pedidos conectados', href: `${base}/dashboard?workspace=orders` }],
        inventory: [{ label: 'Abrir conteos y diferencias', href: `${base}/dashboard?workspace=inventory` }],
        purchases: [{ label: 'Abrir pedidos operativos', href: `${base}/dashboard?workspace=orders` }],
        expenses: [{ label: 'Abrir Caja y registrar egreso', href: `${base}/cash` }],
        customers: [{ label: 'Abrir POS y buscar cliente', href: `${base}/pos` }],
        users: [{ label: 'Administrar miembros del equipo', href: '/settings/teams' }],
        settings: [{ label: 'Abrir preferencias de cuenta', href: '/settings/profile' }],
    };
    const available = destinations[module.key] ?? [];
    const Icon = module.icon;

    return <>
        <Head title={module.title} />
        <main className="min-h-[calc(100vh-3rem)] bg-[#f5f7fb] px-4 py-6 text-[#142640] sm:px-6 lg:px-8">
            <div className="mx-auto max-w-6xl space-y-6">
                <Link href={base ? `${base}/dashboard` : '/'} className="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-[#075fe4]"><ArrowLeft className="size-4" /> Volver al inicio</Link>
                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="border-b border-slate-100 bg-gradient-to-br from-white via-white to-blue-50/70 p-6 sm:p-9">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div className="flex gap-4">
                                <div className="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#075fe4]"><Icon className="size-6" /></div>
                                <div><p className="text-xs font-bold uppercase tracking-[.16em] text-slate-400">{module.group} · ENVAX OS</p><h1 className="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">{module.title}</h1><p className="mt-2 max-w-2xl text-sm leading-6 text-slate-500">{module.description}</p></div>
                            </div>
                            <ModuleStatusBadge status={module.status} />
                        </div>
                    </div>
                    <div className="grid gap-5 p-6 sm:p-9 lg:grid-cols-[1.2fr_.8fr]">
                        <div className="rounded-xl border border-slate-200 p-5 sm:p-6">
                            <div className="flex items-center gap-2 text-sm font-semibold"><CircleHelp className="size-4 text-[#075fe4]" /> Estado de entrega</div>
                            <p className="mt-3 text-sm leading-6 text-slate-600">{module.detail}</p>
                            <div className="mt-5 flex items-start gap-3 rounded-lg bg-slate-50 p-4 text-sm text-slate-600"><LockKeyhole className="mt-0.5 size-4 shrink-0 text-slate-400" /><span>Esta vista no registra operaciones. Solo se ofrecen accesos a flujos que ya existen.</span></div>
                        </div>
                        <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-5 sm:p-6">
                            <h2 className="text-sm font-semibold">Accesos disponibles</h2>
                            {available.length ? <div className="mt-4 space-y-2">{available.map((destination) => <Button key={destination.label} asChild variant="outline" className="h-auto min-h-11 w-full justify-between whitespace-normal bg-white py-3 text-left"><Link href={destination.href}>{destination.label}<ArrowUpRight className="ml-3 size-4 shrink-0" /></Link></Button>)}</div> : <p className="mt-3 text-sm leading-6 text-slate-500">No hay todavía una operación conectada en esta sección. El acceso quedará habilitado al completar el flujo de extremo a extremo.</p>}
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </>;
}
