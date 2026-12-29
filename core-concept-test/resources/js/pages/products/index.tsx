import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { ArrowLeft, Barcode, Box, LoaderCircle, PackageSearch, Plus, Save, Search, Trash2, Warehouse } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { ModuleStatusBadge } from '@/components/module-status';
import { Button } from '@/components/ui/button';

type Price = { minimum_quantity: number; unit_price: number; currency: string };
type PackagingUnit = { code: string; label: string; factor: number; barcode: string | null; is_base: boolean };
type Product = {
    id: number; sku: string; name: string; barcode: string | null; unit: string;
    active: boolean; reference_cost: number; stock_on_hand: number; stock_available: number; prices: Price[];
    brand: string | null; categories: string[]; tax_code: string | null; tax_rate_percent: number | null;
    tax_included: boolean | null; low_stock_threshold: number | null; packaging_units: PackagingUnit[];
};
type Draft = {
    brand: string; categories: string; tax_code: string; tax_rate_percent: string;
    tax_included: boolean; low_stock_threshold: string; packaging_units: PackagingUnit[];
};
type Props = { currentTeam?: { slug: string } | null };

async function loadProducts(q: string): Promise<Product[]> {
    const response = await fetch(`/api/v1/warehouse/products${q ? `?q=${encodeURIComponent(q)}` : ''}`, {
        credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(body.message ?? `No se pudo consultar productos (${response.status}).`);
    return body.products as Product[];
}

function draftFrom(product: Product): Draft {
    return {
        brand: product.brand ?? '', categories: product.categories.join(', '),
        tax_code: product.tax_code ?? '', tax_rate_percent: product.tax_rate_percent?.toString() ?? '',
        tax_included: product.tax_included ?? true,
        low_stock_threshold: product.low_stock_threshold?.toString() ?? '',
        packaging_units: product.packaging_units.map((unit) => ({ ...unit })),
    };
}

const money = (value: number, currency = 'COP') => new Intl.NumberFormat('es-CO', { style: 'currency', currency, maximumFractionDigits: 2 }).format(value);

export default function ProductsIndex() {
    const { currentTeam } = usePage<Props>().props;
    const [query, setQuery] = useState('');
    const [products, setProducts] = useState<Product[]>([]);
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [editing, setEditing] = useState(false);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const selected = useMemo(() => products.find((product) => product.id === selectedId) ?? products[0] ?? null, [products, selectedId]);
    const [draft, setDraft] = useState<Draft | null>(null);

    useEffect(() => {
        let live = true;
        const timer = window.setTimeout(() => {
            setLoading(true); setError('');
            void loadProducts(query.trim()).then((rows) => {
                if (!live) return;
                setProducts(rows); setSelectedId((current) => rows.some((product) => product.id === current) ? current : rows[0]?.id ?? null);
            }).catch((caught: Error) => { if (live) setError(caught.message); })
                .finally(() => { if (live) setLoading(false); });
        }, query ? 250 : 0);
        return () => { live = false; window.clearTimeout(timer); };
    }, [query]);

    useEffect(() => {
        if (selected) setDraft(draftFrom(selected));
        setEditing(false); setNotice('');
    }, [selected?.id]);

    function updateUnit(index: number, key: keyof PackagingUnit, value: string | boolean) {
        setDraft((current) => current ? ({
            ...current,
            packaging_units: current.packaging_units.map((unit, unitIndex) => unitIndex === index
                ? { ...unit, [key]: key === 'factor' ? Number(value) : value }
                : unit),
        }) : current);
    }

    async function saveProfile() {
        if (!selected || !draft) return;
        setSaving(true); setError(''); setNotice('');
        try {
            const response = await fetch(`/api/v1/warehouse/products/${encodeURIComponent(selected.sku)}/commercial-profile`, {
                method: 'PUT', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    brand: draft.brand.trim() || null,
                    categories: draft.categories.split(',').map((value) => value.trim()).filter(Boolean),
                    tax_code: draft.tax_code.trim() || null,
                    tax_rate_percent: draft.tax_code.trim() ? Number(draft.tax_rate_percent) : null,
                    tax_included: draft.tax_code.trim() ? draft.tax_included : null,
                    low_stock_threshold: draft.low_stock_threshold === '' ? null : Number(draft.low_stock_threshold),
                    packaging_units: draft.packaging_units,
                }),
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) {
                const firstError = body.errors ? Object.values(body.errors as Record<string, string[]>)[0]?.[0] : null;
                throw new Error(firstError ?? body.message ?? `No se pudo guardar la ficha (${response.status}).`);
            }
            setProducts((current) => current.map((product) => product.id === selected.id ? { ...product, ...body.product } : product));
            setEditing(false); setNotice('Ficha comercial guardada y registrada en auditoría.');
        } catch (caught) { setError(caught instanceof Error ? caught.message : 'No se pudo guardar la ficha.'); }
        finally { setSaving(false); }
    }

    return <>
        <Head title="Productos" />
        <main className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8">
            <div className="mx-auto max-w-7xl space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button variant="ghost" className="-ml-3 text-[#075fe4]" onClick={() => currentTeam && router.visit(`/${currentTeam.slug}/dashboard`)}><ArrowLeft className="size-4" /> Volver al resumen</Button>
                    <Badge className="border-0 bg-blue-50 text-[#075fe4] hover:bg-blue-50"><PackageSearch className="mr-1 size-3.5" /> Maestro comercial</Badge>
                </div>
                <header><div className="flex flex-wrap items-center gap-3"><h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">Productos</h1><ModuleStatusBadge status="FUNCIONAL" /></div><p className="mt-1 text-xs font-semibold uppercase tracking-[0.16em] text-[#075fe4]">Warehouse + Pricing</p><p className="mt-1 text-sm text-slate-500">Identidad, empaque, impuesto y reposición del SKU seleccionado.</p></header>
                {notice && <p role="status" className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{notice}</p>}
                {error && <p role="alert" className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{error}</p>}
                <div className="grid gap-5 lg:grid-cols-[minmax(260px,0.8fr)_minmax(0,1.6fr)]">
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div className="border-b border-slate-100 p-4"><label className="relative block"><Search className="absolute left-3 top-3 size-4 text-slate-400" /><input aria-label="Buscar productos" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="SKU, nombre o código de barras" className="h-10 w-full rounded-lg border border-slate-200 pl-9 pr-3 text-sm outline-none focus:border-[#075fe4]" /></label><p className="mt-2 text-xs text-slate-400">Hasta 100 productos activos de esta sede.</p></div>
                        {loading ? <p className="p-5 text-sm text-slate-500">Cargando productos…</p> : products.length === 0 ? <p className="p-5 text-sm text-slate-500">No hay productos que coincidan con la búsqueda.</p> : <ul className="max-h-[680px] overflow-auto p-2">{products.map((product) => <li key={product.id}><button onClick={() => setSelectedId(product.id)} className={`w-full rounded-lg p-3 text-left transition ${selected?.id === product.id ? 'bg-blue-50 ring-1 ring-blue-100' : 'hover:bg-slate-50'}`}><span className="flex items-start justify-between gap-2"><span className="min-w-0"><span className="block truncate text-sm font-semibold">{product.name}</span><span className="mt-1 block text-xs text-slate-500">{product.sku} · {product.unit}</span></span><span className="shrink-0 text-right text-xs text-slate-500">{product.prices[0] ? money(product.prices[0].unit_price, product.prices[0].currency) : 'Sin precio'}</span></span></button></li>)}</ul>}
                    </section>
                    {selected && draft ? <section className="space-y-4">
                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <div className="flex flex-wrap items-start justify-between gap-3"><div className="flex gap-3"><div className="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#075fe4]"><Box className="size-6" /></div><div><p className="text-xs font-medium text-slate-400">SKU {selected.sku}</p><h2 className="mt-1 text-xl font-semibold">{selected.name}</h2><p className="mt-1 text-sm text-slate-500">ID {selected.id} · {selected.unit}</p></div></div><div className="flex items-center gap-2"><Badge variant={selected.active ? 'default' : 'secondary'}>{selected.active ? 'Activo' : 'Inactivo'}</Badge>{!editing && <Button variant="outline" onClick={() => setEditing(true)}>Editar ficha</Button>}</div></div>
                            <div className="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4"><Metric label="Código de barras / GTIN" value={selected.barcode || 'Sin registrar'} icon={<Barcode className="size-4" />} /><Metric label="Costo de referencia" value={money(selected.reference_cost)} /><Metric label="Stock disponible" value={`${selected.stock_available} ${selected.unit}`} icon={<Warehouse className="size-4" />} /><Metric label="Existencia física" value={`${selected.stock_on_hand} ${selected.unit}`} /></div>
                        </div>
                        {editing ? <div className="space-y-4">
                            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><h3 className="font-semibold">Identidad y clasificación</h3><div className="mt-4 grid gap-4 sm:grid-cols-2"><Field label="Marca"><input value={draft.brand} onChange={(event) => setDraft({ ...draft, brand: event.target.value })} placeholder="Nombre de marca" className={inputClass} /></Field><Field label="Categorías"><input value={draft.categories} onChange={(event) => setDraft({ ...draft, categories: event.target.value })} placeholder="Contenedores, Desechables" className={inputClass} /><span className="mt-1 block text-xs font-normal text-slate-400">Separá varias categorías con coma.</span></Field></div></section>
                            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><h3 className="font-semibold">Impuesto y reposición</h3><p className="mt-1 text-xs text-slate-500">La tasa se registra tal como fue aprobada para este producto. No se calcula ni se completa automáticamente.</p><div className="mt-4 grid gap-4 sm:grid-cols-2"><Field label="Código de impuesto"><input value={draft.tax_code} onChange={(event) => setDraft({ ...draft, tax_code: event.target.value })} placeholder="Ej. IVA" className={inputClass} /></Field><Field label="Tasa (%)"><input type="number" min="0" max="100" step="0.01" value={draft.tax_rate_percent} onChange={(event) => setDraft({ ...draft, tax_rate_percent: event.target.value })} disabled={!draft.tax_code} placeholder="Sin tasa" className={inputClass} /></Field><Field label="Alerta de stock bajo"><input type="number" min="0" step="0.0001" value={draft.low_stock_threshold} onChange={(event) => setDraft({ ...draft, low_stock_threshold: event.target.value })} placeholder="Sin alerta" className={inputClass} /></Field><label className={`flex items-center gap-2 self-end pb-3 text-sm ${draft.tax_code ? 'text-slate-700' : 'text-slate-400'}`}><input type="checkbox" checked={draft.tax_included} disabled={!draft.tax_code} onChange={(event) => setDraft({ ...draft, tax_included: event.target.checked })} className="size-4 accent-[#075fe4]" /> El precio incluye el impuesto</label></div></section>
                            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><div className="flex flex-wrap items-start justify-between gap-3"><div><h3 className="font-semibold">Presentaciones y equivalencias</h3><p className="mt-1 text-xs text-slate-500">Factor expresado en unidades base. Debe haber una sola base con factor 1.</p></div><Button type="button" variant="outline" size="sm" onClick={() => setDraft({ ...draft, packaging_units: [...draft.packaging_units, { code: '', label: '', factor: 1, barcode: null, is_base: false }] })}><Plus className="size-4" /> Agregar presentación</Button></div><div className="mt-4 space-y-3">{draft.packaging_units.map((unit, index) => <div key={index} className="grid gap-3 rounded-lg border border-slate-100 p-3 sm:grid-cols-[0.7fr_1.2fr_0.7fr_1fr_auto]"><Field label="Código"><input value={unit.code} onChange={(event) => updateUnit(index, 'code', event.target.value)} placeholder="UN, CJ50" className={inputClass} /></Field><Field label="Nombre"><input value={unit.label} onChange={(event) => updateUnit(index, 'label', event.target.value)} placeholder="Unidad, Caja 50" className={inputClass} /></Field><Field label="Factor base"><input type="number" min="0.0001" step="0.0001" value={unit.factor} disabled={unit.is_base} onChange={(event) => updateUnit(index, 'factor', event.target.value)} className={inputClass} /></Field><Field label="GTIN de presentación"><input value={unit.barcode ?? ''} onChange={(event) => updateUnit(index, 'barcode', event.target.value)} placeholder="Opcional" className={inputClass} /></Field><div className="flex items-end gap-2 pb-2"><label className="flex items-center gap-1 text-xs text-slate-600"><input type="checkbox" checked={unit.is_base} onChange={(event) => updateUnit(index, 'is_base', event.target.checked)} className="accent-[#075fe4]" /> Base</label><button type="button" aria-label={`Eliminar presentación ${unit.label || index + 1}`} disabled={draft.packaging_units.length === 1 || unit.is_base} onClick={() => setDraft({ ...draft, packaging_units: draft.packaging_units.filter((_, unitIndex) => unitIndex !== index) })} className="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-700 disabled:opacity-30"><Trash2 className="size-4" /></button></div></div>)}</div></section>
                            <div className="flex flex-wrap justify-end gap-2"><Button type="button" variant="outline" onClick={() => { setDraft(draftFrom(selected)); setEditing(false); }}>Cancelar</Button><Button type="button" className="bg-[#075fe4] text-white hover:bg-[#054fbd]" disabled={saving} onClick={() => void saveProfile()}>{saving ? <LoaderCircle className="size-4 animate-spin" /> : <Save className="size-4" />}{saving ? 'Guardando…' : 'Guardar ficha'}</Button></div>
                        </div> : <>
                            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><h3 className="font-semibold">Clasificación</h3><div className="mt-4 grid gap-3 sm:grid-cols-2"><Metric label="Marca" value={selected.brand || 'Sin registrar'} /><Metric label="Categorías" value={selected.categories.length ? selected.categories.join(', ') : 'Sin clasificar'} /></div></section>
                            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><h3 className="font-semibold">Empaque y cantidades</h3><div className="mt-4 overflow-x-auto"><table className="w-full min-w-[520px] text-left text-sm"><thead className="bg-slate-50 text-xs text-slate-500"><tr><th className="px-3 py-2 font-medium">Presentación</th><th className="px-3 py-2 font-medium">Código</th><th className="px-3 py-2 text-right font-medium">Equivale a</th><th className="px-3 py-2 font-medium">GTIN</th></tr></thead><tbody>{selected.packaging_units.map((unit) => <tr key={unit.code} className="border-t border-slate-100"><td className="px-3 py-3">{unit.label}{unit.is_base && <Badge variant="outline" className="ml-2">Base</Badge>}</td><td className="px-3 py-3">{unit.code}</td><td className="px-3 py-3 text-right">{unit.factor} {selected.unit}</td><td className="px-3 py-3">{unit.barcode || '—'}</td></tr>)}</tbody></table></div><p className="mt-2 text-xs text-slate-500">Existencia: {selected.stock_available} {selected.unit} disponibles de {selected.stock_on_hand} físicos.</p></section>
                            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><h3 className="font-semibold">Venta y control</h3><div className="mt-4 grid gap-3 sm:grid-cols-2"><Metric label="Impuesto" value={selected.tax_code && selected.tax_rate_percent !== null ? `${selected.tax_code} ${selected.tax_rate_percent}% · ${selected.tax_included ? 'incluido' : 'se suma al precio'}` : 'Sin configurar'} /><Metric label="Alerta bajo stock" value={selected.low_stock_threshold === null ? 'Sin alerta' : `${selected.low_stock_threshold} ${selected.unit}`} /></div><div className="mt-5 border-t border-slate-100 pt-4"><div className="flex items-center justify-between gap-3"><div><h4 className="text-sm font-semibold">Precios por cantidad</h4><p className="mt-1 text-xs text-slate-500">Tarifas activas vigentes en Pricing para esta sede.</p></div><Badge variant="outline">{selected.prices.length} niveles</Badge></div>{selected.prices.length ? <div className="mt-3 overflow-hidden rounded-lg border border-slate-100"><table className="w-full text-left text-sm"><thead className="bg-slate-50 text-xs text-slate-500"><tr><th className="px-3 py-2.5 font-medium">Desde cantidad</th><th className="px-3 py-2.5 text-right font-medium">Precio unitario</th></tr></thead><tbody>{selected.prices.map((price) => <tr key={`${price.currency}-${price.minimum_quantity}`} className="border-t border-slate-100"><td className="px-3 py-3">{price.minimum_quantity} {selected.unit} o más</td><td className="px-3 py-3 text-right font-semibold">{money(price.unit_price, price.currency)}</td></tr>)}</tbody></table></div> : <p className="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">No hay un precio activo. Pricing debe configurarlo antes de vender.</p>}</div></section>
                        </>}
                    </section> : <section className="grid min-h-64 place-items-center rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">{loading ? 'Cargando ficha…' : 'Seleccioná un producto para abrir su ficha.'}</section>}
                </div>
            </div>
        </main>
    </>;
}

const inputClass = 'mt-1.5 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm font-normal outline-none focus:border-[#075fe4] focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50';

function Field({ label, children }: { label: string; children: React.ReactNode }) {
    return <label className="block text-xs font-semibold text-slate-600">{label}{children}</label>;
}

function Metric({ label, value, icon }: { label: string; value: string; icon?: React.ReactNode }) {
    return <div className="rounded-lg border border-slate-100 p-3"><div className="flex items-center gap-1.5 text-xs text-slate-500">{icon}{label}</div><div className="mt-1.5 break-words text-sm font-semibold text-[#102d58]">{value}</div></div>;
}
