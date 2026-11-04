# ADR-0005 — Contratos REST versionados y operaciones idempotentes

- Estado: Aceptado para V1
- Fecha: 2026-11-04

## Contexto

Frontends independientes, reintentos HTTP, procesos offline acotados y adapters externos pueden repetir o retrasar comandos. Un 200 OK no prueba que el dominio confirmó el hecho.

## Decisión

Exponer REST bajo /api/v1, DTOs/Resources explícitos, Problem Details para errores, Idempotency-Key para comandos repetibles, X-Correlation-Id para trazabilidad y versión/concurrencia cuando aplique. Los resultados distinguen accepted, pending, rejected, duplicate y needs-review. Los eventos llevan envelope y eventVersion.

## Consecuencias

Positivas: clientes desacoplados, replay seguro, diagnósticos y evolución compatible.

Negativas: persistir claves/resultados, definir retención, mantener compatibilidad y probar conflictos.

## Alternativas descartadas

- Serializar Eloquent directamente.
- Usar sólo HTTP status sin estado de negocio.
- Resolver duplicados con last write wins.
- Introducir broker/event sourcing completo antes de una integración real.

