import type { LucideIcon } from 'lucide-react';
import { Banknote, Boxes, ClipboardList, CreditCard, FileText, HandCoins, LayoutDashboard, PackageCheck, PackageSearch, ReceiptText, RotateCcw, Settings2, ShoppingBag, ShoppingCart, Users } from 'lucide-react';

export type ModuleStatus = 'FUNCIONAL' | 'PARCIAL' | 'DEMOSTRACIÓN' | 'PENDIENTE';
export type EnvaxModule = { key: string; title: string; description: string; href: string; group: string; status: ModuleStatus; icon: LucideIcon; detail: string };

export const modules: EnvaxModule[] = [
    { key: 'dashboard', title: 'Inicio', description: 'Accesos y estado del espacio de trabajo.', href: 'dashboard', group: 'General', status: 'PARCIAL', icon: LayoutDashboard, detail: 'Marco visual y navegación consolidados; indicadores operativos aún no conectados.' },
    { key: 'pos', title: 'POS y ventas', description: 'Registrar ventas y consultar comprobantes.', href: 'pos', group: 'Ventas', status: 'PARCIAL', icon: ShoppingCart, detail: 'La venta en efectivo, cliente, producto, cotización de precio e impuestos persisten por API. El nuevo carrito con varios productos aún requiere recorrido manual; el backend actual solo admite efectivo.' },
    { key: 'cash', title: 'Caja y turnos', description: 'Apertura, movimientos, arqueos, relevo y cierre.', href: 'cash', group: 'Ventas', status: 'FUNCIONAL', icon: Banknote, detail: 'Operaciones de Caja conectadas a API y base de datos; las políticas de aprobación dependen de los permisos configurados.' },
    { key: 'products', title: 'Productos y precios', description: 'Catálogo, presentaciones, impuestos y escalas.', href: 'products', group: 'Ventas', status: 'FUNCIONAL', icon: Boxes, detail: 'Consulta y edición de perfil, presentaciones y precios existentes persisten en Core/Warehouse/Pricing.' },
    { key: 'orders', title: 'Pedidos y faltantes', description: 'Consultar y gestionar pedidos operativos.', href: 'orders', group: 'Operación', status: 'PARCIAL', icon: ClipboardList, detail: 'Existe flujo conectado para pedidos y revisión; faltan estados y cobertura del ciclo comercial completo.' },
    { key: 'inventory', title: 'Inventario y conteos', description: 'Conteos cíclicos y revisión de diferencias.', href: 'inventory', group: 'Operación', status: 'PARCIAL', icon: PackageSearch, detail: 'El flujo de conteos y revisión existente opera contra Warehouse; faltan vistas completas de existencias y movimientos.' },
    { key: 'purchases', title: 'Compras y recepción', description: 'Órdenes de compra, recepción y proveedores.', href: 'purchases', group: 'Operación', status: 'PARCIAL', icon: PackageCheck, detail: 'Hay servicios de dominio disponibles; la interfaz integral de compras y recepción sigue pendiente.' },
    { key: 'suppliers', title: 'Proveedores', description: 'Directorio y condiciones de abastecimiento.', href: 'suppliers', group: 'Operación', status: 'PENDIENTE', icon: ShoppingBag, detail: 'No hay una pantalla completa de gestión de proveedores conectada.' },
    { key: 'expenses', title: 'Gastos y soportes', description: 'Registrar egresos y consultar soportes.', href: 'expenses', group: 'Finanzas', status: 'FUNCIONAL', icon: ReceiptText, detail: 'El registro de egreso está disponible desde Caja. La gestión documental independiente está pendiente.' },
    { key: 'credit', title: 'Créditos y cartera', description: 'Saldos, abonos y seguimiento de cartera.', href: 'credit', group: 'Finanzas', status: 'PENDIENTE', icon: HandCoins, detail: 'La interfaz completa de créditos, abonos y cartera no está implementada.' },
    { key: 'returns', title: 'Devoluciones', description: 'Registrar y seguir devoluciones de venta.', href: 'returns', group: 'Finanzas', status: 'PENDIENTE', icon: RotateCcw, detail: 'No hay flujo de devolución completo conectado.' },
    { key: 'customers', title: 'Clientes y CRM', description: 'Buscar clientes y ver información comercial.', href: 'customers', group: 'Relaciones', status: 'PARCIAL', icon: Users, detail: 'Existe consulta de cliente utilizada en POS; falta una pantalla CRM integral.' },
    { key: 'conversations', title: 'Conversaciones', description: 'Seguimiento de conversaciones y tareas.', href: 'conversations', group: 'Relaciones', status: 'PENDIENTE', icon: FileText, detail: 'No hay bandeja de conversaciones conectada.' },
    { key: 'reports', title: 'Informes', description: 'Indicadores y reportes operativos.', href: 'reports', group: 'Administración', status: 'PENDIENTE', icon: FileText, detail: 'No se muestran reportes hasta conectar consultas verificables.' },
    { key: 'users', title: 'Usuarios y permisos', description: 'Miembros, roles y acceso del equipo.', href: 'users', group: 'Administración', status: 'PARCIAL', icon: CreditCard, detail: 'La administración de equipo existente está disponible; el mapa de permisos por operación necesita consolidación.' },
    { key: 'settings', title: 'Configuración', description: 'Preferencias de cuenta y espacio de trabajo.', href: 'settings', group: 'Administración', status: 'PARCIAL', icon: Settings2, detail: 'Preferencias de perfil, seguridad y apariencia existentes; configuración comercial aún incompleta.' },
];

export const statusTone: Record<ModuleStatus, string> = {
    FUNCIONAL: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    PARCIAL: 'border-amber-200 bg-amber-50 text-amber-800',
    DEMOSTRACIÓN: 'border-blue-200 bg-blue-50 text-blue-800',
    PENDIENTE: 'border-slate-200 bg-slate-100 text-slate-600',
};

const requiredPermissions: Record<string, string[]> = {
    pos: ['sales.create'], cash: ['cash.sessions.view'], products: ['catalog.products.manage'],
    orders: ['orders.create'], inventory: ['warehouse.counts.create'], expenses: ['cash.expenses.create', 'cash.sessions.view'],
};

export function visibleModulesFor(permissions: string[], teamRole?: string) {
    return modules.filter((module) => {
        if (module.key === 'users' && teamRole === 'member') return false;
        const required = requiredPermissions[module.key];
        return !required || required.some((permission) => permissions.includes(permission));
    });
}
