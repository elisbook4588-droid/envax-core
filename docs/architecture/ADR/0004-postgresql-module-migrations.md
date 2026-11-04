# ADR-0004 — PostgreSQL con migraciones propiedad del módulo

- Estado: Aceptado para V1
- Fecha: 2026-11-04

## Contexto

PostgreSQL cubre transacciones locales, constraints, índices y consultas de los slices iniciales. El riesgo principal no es el motor sino que una base compartida destruya ownership.

## Decisión

Usar PostgreSQL con una base inicial y tablas propiedad de cada módulo. Migraciones y modelos Eloquent viven bajo el módulo; FKs cross-module no se usan. Las referencias externas se validan por contrato/caso de uso.

## Consecuencias

Positivas: operación simple, constraints locales y separación futura posible.

Negativas: algunas integridades cross-module son de aplicación; read models y reconciliación pueden ser necesarios.

## Alternativas descartadas

- Una base por microservicio desde el inicio.
- Tablas globales y FKs entre módulos.
- Repositorio genérico CRUD como abstracción principal.

