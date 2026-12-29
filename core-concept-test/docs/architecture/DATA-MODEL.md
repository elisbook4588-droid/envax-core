# Modelo de datos — Dominios y ownership (Clase 3)

**Fuente:** `docs/patterns/04-REUSE-MATRIX.md §5-6`, `docs/patterns/03-DOMAIN-SPECIFIC-RULES.md §5-6`, `docs/patterns/05-ARCHITECTURAL-IMPLICATIONS.md §9`.

## Principio

Cada tabla tiene un **dueño** (el dominio que puede escribirla). Otros dominios pueden **leer** por referencia de ID suelto, nunca escribir directamente. No hay foreign keys **entre dominios** (solo referencias por ID suelto + `organization_id`/`site_id` para aislamiento multiempresa — Matriz D-01). Sí se usan foreign keys dentro del mismo dominio cuando expresan una dependencia de integridad local; por ejemplo, `cycle_count_lines.cycle_count_id` referencia `cycle_counts`.

## Tablas por dominio

### Core — Identidad, permisos, auditoría

| Tabla | Dueño | ¿Pueden leer otros dominios? | Notas |
|-------|-------|------------------------------|-------|
| `organizations` | Core | Sí (solo lectura por ID) | Empresa/tenant. Aislador principal. |
| `sites` | Core | Sí (solo lectura por ID) | Sede/almacén dentro de organización. |
| `roles` | Core | Sí (solo lectura por ID) | Rol dentro de organización. |
| `permissions` | Core | Sí (solo lectura por ID) | Permiso por operación (no por pantalla). |
| `role_user` | Core | Sí (solo lectura) | Pivot usuario–rol. |
| `permission_role` | Core | Sí (solo lectura) | Pivot permiso–rol. |
| `organization_user` | Core | Sí (solo lectura) | Pivot usuario–organización. |
| `site_user` | Core | Sí (solo lectura) | Pivot usuario–sede. |
| `audit_logs` | Core | Sí (solo lectura) | Trazabilidad de todos los dominios. Actor, acción, antes/después, correlación. |
| `users` (extendida) | Core | Sí (solo lectura) | Agrega `organization_id`, `current_site_id`. |

### Warehouse — WMS acotado (inventario físico)

| Tabla | Dueño | ¿Pueden leer otros dominios? | Notas |
|-------|-------|------------------------------|-------|
| `products` | Warehouse | Sí (solo lectura por ID/SKU) | SKU, marca, categorías, unidad base, presentaciones y umbral de bajo stock. GTIN mapeado es opcional. No contiene precio ni regla tributaria. |
| `stock_balances` | Warehouse | Sí (solo lectura por ID) | Saldo físico por producto/ubicación/lote. No se edita directamente. |
| `stock_movements` | Warehouse | Sí (solo lectura) | Movimiento confirmado: origen, destino, cantidad, operador, evidencia. |
| `cycle_counts` | Warehouse | Sí (solo lectura) | Conteo cíclico: estado pending_review/approved/rejected. |
| `cycle_count_lines` | Warehouse | Sí (solo lectura) | Líneas de conteo: cantidad contada vs. sistema, diferencia (evidencia). |

`cycle_count_lines.cycle_count_id` tiene FK intra-dominio con borrado en cascada. La migración falla explícitamente si encuentra huérfanos existentes; no los elimina ni los repara de forma automática.

La idempotencia usa una restricción única parcial en PostgreSQL para `(created_by, device_id, idempotency_key)` cuando las dos columnas de compatibilidad histórica no son nulas. En SQLite/MySQL se mantiene un índice único convencional, cuyo comportamiento con `NULL` permite múltiples registros históricos. Los nuevos conteos son obligatorios en aplicación y almacenan `idempotency_fingerprint`; una misma clave con huella distinta devuelve conflicto `409`. Los registros históricos sin huella no pueden reconstruirse de forma segura y no se consideran equivalentes a un payload nuevo.

**Regla C-06:** solo confirmación física válida modifica saldo. Una reserva no es stock. `difference` en `cycle_count_lines` es evidencia, no ajuste automático.

### Pricing — precios y reglas tributarias

| Tabla | Dueño | ¿Pueden leer otros dominios? | Notas |
|-------|-------|------------------------------|-------|
| `product_price_tiers` | Pricing | Sí (solo lectura por cotización) | Tarifas activas por producto, cantidad, moneda y vigencia. |
| `product_tax_rules` | Pricing | Sí (solo lectura) | Código, tasa porcentual y tratamiento de precio con/sin impuesto por producto y sede. `product_id` es una referencia suelta a Warehouse. |

Las reglas tributarias se guardan en Pricing. Warehouse conserva la identidad física/comercial del SKU, sus presentaciones y el umbral de reposición.

### Sales — ventas POS y comprobantes

| Tabla | Dueño | ¿Pueden leer otros dominios? | Notas |
|-------|-------|------------------------------|-------|
| `sales` | Sales | Sí (solo lectura por comprobante) | Venta completada, subtotales gravables, impuesto total, total cobrado, caja y referencias a CRM. |
| `sale_lines` | Sales | Sí (solo lectura por venta) | Snapshot de SKU, nombre, precio, regla tributaria aplicada, base gravable, impuesto y total de línea. |
| `sale_payments` | Sales | Sí (solo lectura por venta) | Pago capturado y moneda. |

El comprobante conserva los valores tributarios de la operación aunque Pricing cambie la regla del producto después. La venta cobra el total gravable más impuesto, actualiza stock y caja dentro de una transacción y deja auditoría.

### Orders — OMS acotado (pedido comercial)

| Tabla | Dueño | ¿Pueden leer otros dominios? | Notas |
|-------|-------|------------------------------|-------|
| `orders` | Orders | Sí (solo lectura por ID) | Pedido, número único, status (draft/confirmed/in_preparation/cancelled), `customer_id` referencia suelta a CRM. |
| `order_lines` | Orders | Sí (solo lectura por ID) | Línea con `quantity_ordered`, `quantity_fulfilled`, `quantity_remaining`, `product_id` referencia suelta a Warehouse. |
| `order_status_history` | Orders | Sí (solo lectura) | Transiciones de estado con actor y motivo. |

**Regla C-03/C-04:** cambios/cancelación dependen de etapa. Después de despacho, cancelación es compensación, no edición silenciosa. `customer_id` es referencia suelta (no FK cross-domain).

### Crm — CRM acotado (relaciones comerciales)

| Tabla | Dueño | ¿Pueden leer otros dominios? | Notas |
|-------|-------|------------------------------|-------|
| `customers` | Crm | Sí (solo lectura por ID) | Cliente transaccional, razón social, tax_id. |
| `contacts` | Crm | Sí (solo lectura por ID) | Contacto vinculado a customer (FK dentro del mismo dominio). |
| `customer_activities` | Crm | Sí (solo lectura) | Actividad comercial: llamada, visita, email. |

**Regla C-01/C-02:** actividad completada no prueba venta; oportunidad ganada no es cobro. `customers` no es agregado universal (no `Customer` compartido con OMS/ERP).

### Cashier — Caja (ERP acotado a caja/pagos/obligaciones)

| Tabla | Dueño | ¿Pueden leer otros dominios? | Notas |
|-------|-------|------------------------------|-------|
| `cash_sessions` | Cashier | Sí (solo lectura por ID) | Sesión de caja: open/closed, monto de apertura, esperado, declarado. |
| `cash_movements` | Cashier | Sí (solo lectura) | Ingreso/egreso con referencia opcional a comprobante. |
| `cash_counts` | Cashier | Sí (solo lectura) | Conteo físico de efectivo: declarado vs. esperado, diferencia, revisión. |

**Regla C-10:** caja, pago, aplicación, conciliación son ciclos separados. No se puede cerrar caja dos veces. No hay `movement` genérico.

## Reglas de aislamiento

### Revisión de conteos Warehouse

- `POST /api/v1/warehouse/counts/{count}/approve` sólo acepta `pending_review`, usa la diferencia persistida y crea uno o más movimientos `adjustment` con `reference_type=cycle_count_approval`; la línea original queda inmutable.
- La respuesta de aprobación expone `movement_ids` como contrato preferido, con todos los movimientos creados en orden estable. `movement_id` se conserva únicamente como alias de compatibilidad del primer movimiento. Un reintento con la misma `Idempotency-Key` devuelve exactamente la misma lista y no crea movimientos adicionales.
- `POST /api/v1/warehouse/counts/{count}/recount` sólo acepta `pending_review` y transiciona a `recount_requested`; no crea una segunda sesión ni modifica stock.
- Ambas acciones requieren `auth`, `verified`, membresía de organización/sede, permisos dedicados (`warehouse.counts.approve` o `warehouse.counts.recount`) e `Idempotency-Key`.
- La decisión queda en `audit_logs`; las claves de idempotencia se almacenan en `cycle_counts`. La UI demo continúa simulando las acciones hasta conectar estos contratos API.

- Toda tabla de dominio (no Core) tiene `organization_id` con índice.
- Toda tabla de dominio (no Core) tiene `site_id` con índice.
- No hay foreign key de una tabla de dominio A a una tabla de dominio B. Las referencias cross-domain son `unsignedBigInteger` sin `constrained()`.
- `audit_logs.subject_id` es `unsignedBigInteger` sin FK (referencia suelta a cualquier entidad).

## Criterio de aprobación (Clase 3)

- [x] `php artisan migrate` corre sin error (validado en SQLite; pendiente PostgreSQL — ver nota abajo).
- [x] Cada tabla de dominio tiene `organization_id` con índice.
- [x] `docs/architecture/DATA-MODEL.md` lista cada tabla, dueño y lectura permitida.
- [x] Ningún dominio tiene FK directa a tabla de otro dominio (verificado en migraciones).
- [ ] Pendiente: ejecutar `php artisan migrate` contra PostgreSQL real (requiere driver `pdo_pgsql` + PostgreSQL disponible vía Docker Desktop).

## Nota de entorno

El criterio completo de la Clase 3 requiere PostgreSQL (no SQLite) para probar concurrencia real. Actualmente:
- PostgreSQL no está disponible (Docker Desktop no arranca desde esta sesión).
- El driver PHP `pdo_pgsql` no está instalado (`php -m` muestra solo `pdo_sqlite`, `pdo_mysql`).

Las migraciones son portable entre SQLite y PostgreSQL. Cuando esté disponible PostgreSQL, cambiar `DB_CONNECTION=pgsql` en `.env`, levantar `docker compose up -d` y ejecutar `php artisan migrate`.
