# HOLAMIGO CORE — Plan de implementación de la primera versión

## Objetivo de V1

Implementar una base pequeña que pruebe límites de dominio y tres capacidades operativas: identidad/auditoría, inventario cíclico y arqueo de caja, con pedido básico como composición. No construir todo ERP/WMS/OMS/CRM.

## Fase 0 — Bootstrap técnico

**Entregables:** Laravel/PHP versionados, Docker Compose con app y PostgreSQL, .env.example sin secretos, health check, CI mínimo y estructura de módulos.

**Criterios:** composer.lock, imagen reproducible, migraciones ejecutables en PostgreSQL y entorno de tests separado. No se agregan microservicios, brokers ni frontend dentro del backend.

## Fase 1 — Identity + Audit mínimos

Implementar organización/sede mínima, usuario, membership, rol/permiso, contexto de actor, AuditRecord append-only, correlation ID y middleware de autorización.

No implementar SSO complejo, multi-tenant avanzado, motor de roles dinámico ni retención legal definitiva.

Pruebas: usuario sin permiso, alcance de sede, revocación, acceso auditado y correlación en error.

## Fase 2 — Catalog mínimo + Inventory cíclico

Implementar SKU, UOM, estado publicado, consulta versionada, almacén/ubicación, StockPosition inicial, conteo, diferencia, aprobación y movimiento de ajuste.

Contrato Catalog → Inventory: ItemReference.

Offline sólo para capturar observación de conteo con deviceId, versión observada e Idempotency-Key.

No implementar picking, FEFO completo, lotes/series avanzados, compras, forecasting o sincronización genérica.

Pruebas: conteo sin diferencia, diferencia dentro/fuera de tolerancia, doble envío, stock movido durante conteo, ubicación bloqueada y reconteo.

## Fase 3 — Cash: arqueo mínimo — IMPLEMENTADA EN VERTICAL INICIAL

Implementar apertura de sesión, movimiento de entrada/salida, conteo de cierre, diferencia, aprobación/ajuste y reversión enlazada.

Implementado en la vertical inicial: apertura única por sede, entradas/salidas idempotentes, conteo pendiente de revisión, aprobación condicionada por diferencia y reversión enlazada. No implementar contabilidad general, facturación electrónica, conciliación bancaria real, pagos productivos ni reglas fiscales definitivas.

Pruebas cubiertas: doble apertura, diferencia con/sin autorización, revisor con permiso separado, idempotencia, reversión sin editar original y auditoría de mutaciones. La suite completa fue verificada también contra PostgreSQL 16 en Docker. Pendiente: cierre sin conteo como escenario explícito.

## Fase 4 — Orders básico como composición — IMPLEMENTADA EN VERTICAL INICIAL

Implementar captura, validación mínima, líneas con referencia Catalog, solicitud de disponibilidad, estado pendiente, liberación idempotente y referencia a pago Cash. Customers sólo como CustomerReference mínima.

Implementado en la vertical inicial: captura con snapshot de SKU, confirmación idempotente, resultado de pago opcional autorizado/rechazado, liberación con consulta de disponibilidad, cancelación antes de release, historial de estados y pantalla de composición. No implementar CRM pipeline, promociones, rutas, multi-carrier, devoluciones complejas ni catálogo de precios completo.

Pruebas cubiertas: SKU retirado/inactivo, falta de stock, retry duplicado, pago pendiente/rechazado, cancelación previa y posterior a release, transiciones, auditoría y aislamiento de referencias CRM. Pendiente: caída del adapter.

## Orden de trabajo

1. Crear módulo y contrato antes de migración.
2. Escribir pruebas de dominio de la invariante.
3. Implementar caso de uso y adapter in-memory.
4. Implementar PostgreSQL/Eloquent adapter.
5. Exponer REST y contract tests.
6. Añadir auditoría, eventos y métricas.
7. Ejecutar revisión de dependencias antes de integrar.

## Definition of Done

- Owner y bounded context documentados.
- Caso de uso y excepciones identificados.
- Invariantes cubiertas por unit tests.
- Migraciones del módulo y constraints revisadas.
- API versionada con errores y correlación.
- Idempotencia si hay retry/offline.
- Evento o auditoría cuando corresponda.
- Integration tests contra PostgreSQL.
- Architecture test sin imports prohibidos.
- Documentación y ADR actualizado.

## Extracción futura

No extraer nada al inicio. Reconsiderar sólo con equipo/ownership independiente, SLA diferente, volumen que lo exija, proveedor/despliegue separado y contrato estable con pruebas.

## Gate para iniciar desarrollo

Cerrar o aceptar explícitamente versión exacta de Laravel/PHP, jurisdicción fiscal, owner de maestros, modelo de organización/sede, operaciones offline, roles y criterios de auditoría. Si una pregunta permanece abierta, aislarla detrás de configuración/contrato; no inventar la regla.

