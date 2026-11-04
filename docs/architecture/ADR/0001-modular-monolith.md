# ADR-0001 — Comenzar con monolito modular

- Estado: Aceptado para V1
- Fecha: 2026-11-04

## Contexto

Holamigo tiene varios bounded contexts, pero todavía no tiene volumen, equipos, SLA, contratos externos ni necesidades de despliegue independiente verificadas. Microservicios ahora agregarían operación distribuida antes de validar el dominio.

## Decisión

Implementar como monolito Laravel modular. Cada bounded context tiene namespaces, casos de uso, persistencia, contratos y pruebas propios. Se prohíben imports de dominio/infraestructura entre módulos.

## Consecuencias

Positivas: transacciones locales simples, bajo costo operativo, refactorización rápida, una imagen Docker y extracción futura basada en contratos.

Negativas: aislamiento de fallas y despliegue son compartidos; se requieren disciplina y tests de arquitectura.

## Alternativas descartadas

- Microservicios desde el día uno: costo y consistencia eventual prematuros.
- MVC global: no protege ownership ni invariantes.
- Framework empresarial propio: duplica Laravel y aumenta mantenimiento.

