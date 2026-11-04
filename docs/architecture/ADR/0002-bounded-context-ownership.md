# ADR-0002 — Ownership por bounded context y contratos

- Estado: Aceptado
- Fecha: 2026-11-04

## Contexto

Customer, Product, Movement, Order, Site y User aparecen en más de un sistema, pero cambian sus invariantes y significado. Compartir entidades para ahorrar código generaría dependencias circulares.

## Decisión

Catalog, Inventory, Orders, Customers, Cash, Identity y Audit poseen sus agregados y datos. Otros módulos consumen referencias, snapshots, comandos o eventos versionados. No se comparten modelos Eloquent ni se escriben tablas de otro owner.

## Consecuencias

Positivas: invariantes locales, lenguaje explícito, extracción futura y fallos parciales honestos.

Negativas: habrá mapping, snapshots y eventual consistency; algunas consultas requerirán read models.

## Alternativas descartadas

- BaseEntity o Movement universal.
- Base de datos sin ownership.
- Integración mediante joins y updates cross-module.

