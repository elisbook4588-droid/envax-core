import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { ArrowLeft, Barcode, Box, PackageSearch, Search, Warehouse } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type Price = { minimum_quantity: number; unit_price: number; currency: string };
type Product = {
    id: number; sku: string; name: string; barcode: string | null; unit: string;
    active: boolean; reference_cost: number; stock_on_hand: number; stock_available: number; prices: Price[];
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

const money = (value: number, currency = 'COP') => new Intl.NumberFormat('es-CO', { style: 'currency', currency, maximumFractionDigits: 2 }).format(value);

export default function ProductsIndex() {
    const { currentTeam } = usePage<Props>().props;
    const [query, setQuery] = useState('');
    const [products, setProducts] = useState<Product[]>([]);
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const selected = useMemo(() => products.find((product) => product.id === selectedId) ?? products[0] ?? null, [products, selectedId]);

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

    return <>
        <Head title="Productos" />
        <main className="min-h-full flex-1 bg-[#f7f9fc] px-4 py-5 text-[#102d58] sm:px-6 lg:px-8">
            <div className="mx-auto max-w-7xl space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button variant="ghost" className="-ml-3 text-[#075fe4]" onClick={() => currentTeam && router.visit(`/${currentTeam.slug}/dashboard`)}><ArrowLeft className="size-4" /> Volver al resumen</Button>
                    <Badge className="border-0 bg-blue-50 text-[#075fe4] hover:bg-blue-50"><PackageSearch className="mr-1 size-3.5" /> Catálogo · datos del Core</Badge>
                </div>
                <header><p className="text-xs font-semibold uppercase tracking-[0.16em] text-[#075fe4]">Warehouse + Pricing</p><h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">Productos</h1><p className="mt-1 text-sm text-slate-500">Ficha comercial y operativa por SKU para la organización y sede de tu sesión.</p></header>
                <div className="grid gap-5 lg:grid-cols-[minmax(260px,0.8fr)_minmax(0,1.6fr)]">
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div className="border-b border-slate-100 p-4"><label className="relative block"><Search className="absolute left-3 top-3 size-4 text-slate-400" /><input aria-label="Buscar productos" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="SKU, nombre o código de barras" className="h-10 w-full rounded-lg border border-slate-200 pl-9 pr-3 text-sm outline-none focus:border-[#075fe4]" /></label><p className="mt-2 text-xs text-slate-400">Mostrando hasta 100 productos activos de esta sede.</p></div>
                        {error ? <p role="alert" className="p-5 text-sm text-red-700">{error}</p> : loading ? <p className="p-5 text-sm text-slate-500">Cargando productos…</p> : products.length === 0 ? <p className="p-5 text-sm text-slate-500">No hay productos que coincidan con la búsqueda.</p> : <ul className="max-h-[620px] overflow-auto p-2">{products.map((product) => <li key={product.id}><button onClick={() => setSelectedId(product.id)} className={`w-full rounded-lg p-3 text-left transition ${selected?.id === product.id ? 'bg-blue-50 ring-1 ring-blue-100' : 'hover:bg-slate-50'}`}><span className="flex items-start justify-between gap-2"><span className="min-w-0"><span className="block truncate text-sm font-semibold">{product.name}</span><span className="mt-1 block text-xs text-slate-500">{product.sku} · {product.unit}</span></span><span className="shrink-0 text-right text-xs text-slate-500">{product.prices[0] ? money(product.prices[0].unit_price, product.prices[0].currency) : 'Sin precio'}</span></span></button></li>)}</ul>}
                    </section>
                    {selected ? <section className="space-y-4">
                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><div className="flex flex-wrap items-start justify-between gap-3"><div className="flex gap-3"><div className="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#075fe4]"><Box className="size-6" /></div><div><p className="text-xs font-medium uppercase tracking-wide text-slate-400">Ficha de producto · ID {selected.id}</p><h2 className="mt-1 text-xl font-semibold">{selected.name}</h2><p className="mt-1 text-sm text-slate-500">SKU {selected.sku}</p></div></div><Badge variant={selected.active ? 'default' : 'secondary'}>{selected.active ? 'Activo' : 'Inactivo'}</Badge></div>
                            <div className="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4"><Metric label="Unidad base" value={selected.unit} /><Metric label="Código de barras / GTIN" value={selected.barcode || 'Sin registrar'} icon={<Barcode className="size-4" />} /><Metric label="Costo de referencia" value={money(selected.reference_cost)} /><Metric label="Stock disponible" value={`${selected.stock_available} ${selected.unit}`} icon={<Warehouse className="size-4" />} /></div>
                            <div className="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Existencia física registrada: <strong className="text-[#102d58]">{selected.stock_on_hand} {selected.unit}</strong>. El saldo se consulta por sede y ubicación; no es un stock global.</div>
                        </div>
                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><div className="flex items-center justify-between gap-3"><div><h3 className="font-semibold">Precios por cantidad</h3><p className="mt-1 text-xs text-slate-500">Tarifas activas vigentes en Pricing para esta sede.</p></div><Badge variant="outline">{selected.prices.length} niveles</Badge></div>{selected.prices.length ? <div className="mt-4 overflow-hidden rounded-lg border border-slate-100"><table className="w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-3 py-2.5 font-medium">Desde cantidad</th><th className="px-3 py-2.5 text-right font-medium">Precio unitario</th></tr></thead><tbody>{selected.prices.map((price) => <tr key={`${price.currency}-${price.minimum_quantity}`} className="border-t border-slate-100"><td className="px-3 py-3">{price.minimum_quantity} {selected.unit} o más</td><td className="px-3 py-3 text-right font-semibold">{money(price.unit_price, price.currency)}</td></tr>)}</tbody></table></div> : <p className="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Este producto no tiene precio activo. Pricing debe configurarlo antes de vender.</p>}</div>
                        <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-4"><h3 className="text-sm font-semibold text-amber-950">Datos comerciales por completar en el Core</h3><p className="mt-1 text-sm text-amber-900">Esta ficha no muestra marca, categorías, presentaciones/relaciones entre unidades ni impuesto porque esos datos aún no tienen un modelo conectado aquí. El costo es solo referencia; no se infiere promedio ni margen.</p></div>
                    </section> : <section className="grid min-h-64 place-items-center rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">{loading ? 'Cargando ficha…' : 'Seleccioná un producto para abrir su ficha.'}</section>}
                </div>
            </div>
        </main>
    </>;
}

function Metric({ label, value, icon }: { label: string; value: string; icon?: React.ReactNode }) {
    return <div className="rounded-lg border border-slate-100 p-3"><div className="flex items-center gap-1.5 text-xs text-slate-500">{icon}{label}</div><div className="mt-1.5 break-words text-sm font-semibold text-[#102d58]">{value}</div></div>;
}
