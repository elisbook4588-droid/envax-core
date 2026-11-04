# Reglas de dependencia — Monolito modular (Clase 2)

**Fuente:** `docs/patterns/05-ARCHITECTURAL-IMPLICATIONS.md §5`, `docs/patterns/04-REUSE-MATRIX.md §1-2`, `docs/patterns/03-DOMAIN-SPECIFIC-RULES.md §6`.

## Principio

Cada dominio es un bounded context con su propio lenguaje, ownership e invariantes. Un dominio solo puede depender de **Core** (infraestructura universal + referencias compartidas), nunca de otro dominio directamente. La comunicación entre dominios se hace por **contratos de hechos confirmados** y **referencias de ID suelto**, nunca por foreign key de base de datos ni por acceso directo a modelos Eloquent de otro dominio.

## Matriz de dependencias permitidas

| Desde → A | Core | Warehouse | Orders | Crm | Cashier |
|-----------|------|-----------|--------|-----|---------|
| **Core** | — | ❌ | ❌ | ❌ | ❌ |
| **Warehouse** | ✅ | — | ❌ | ❌ | ❌ |
| **Orders** | ✅ | ❌ (solo por contrato/puerto) | — | ❌ | ❌ |
| **Crm** | ✅ | ❌ | ❌ | — | ❌ |
| **Cashier** | ✅ | ❌ | ❌ | ❌ | — |

- ✅ = dependencia directa permitida
- ❌ = prohibido; solo comunicación por evento/contrato de hecho

## Qué vive en cada capa (por dominio)

| Capa | Responsabilidad | Puede conocer |
|------|-----------------|---------------|
| `Domain/` | Entidades, valor objects, invariantes, eventos de dominio. Sin Eloquent, sin Laravel. | Nada de infraestructura. |
| `Application/` | Casos de uso, transacción local, autorización de operación, coordenación con puertos. | Puertos de salida (interfaces), dominio propio. |
| `Infrastructure/` | Eloquent models, repositorios concretos, adaptadores de puerto. | Dominio propio + Core. |
| `Http/` | Controladores, requests, resources. Traduce HTTP → caso de uso. | Application + Infrastructure. |

## Reglas específicas (C) que no se universalizan

- No crear agregado `Customer` universal (C-02).
- No crear `Movement` genérico para stock/caja/pago (C-08, C-10).
- No usar `Order.status = completed` como verdad global (C-03).
- No crear factura al crear pedido (C-09).
- No compartir enums `Closed`/`Paid`/`Cancelled` entre dominios (D-03).

## Criterio de aprobación (Clase 2)

- [ ] `app/Domains/{Core,Warehouse,Orders,Crm,Cashier}/` existen, cada una con `Domain/Application/Infrastructure/Http` y `.gitkeep`.
- [ ] Este documento (`docs/architecture/DEPENDENCY-RULES.md`) está escrito y aceptado.
- [ ] `php artisan serve` levanta sin error.
- [ ] (Pendiente Clase 3) Migraciones contra PostgreSQL, no SQLite.
