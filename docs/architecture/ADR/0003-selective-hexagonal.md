# ADR-0003 — Usar arquitectura hexagonal de forma selectiva

- Estado: Aceptado
- Fecha: 2026-11-04

## Contexto

No todos los módulos requieren la misma complejidad. Inventory, Orders y Cash tienen reglas e integraciones que conviene probar aisladas; una interfaz para cada CRUD sería ceremonia sin beneficio.

## Decisión

Domain no dependerá de Laravel. Application orquesta casos de uso y define puertos sólo para persistencia reemplazable, reloj/IDs, integración externa o lectura variable. Infrastructure implementa adapters Laravel/PostgreSQL/HTTP. Catalog e Identity simples pueden usar capas más delgadas sin perder ownership.

## Consecuencias

Positivas: reglas testeables, adapters falsificables y menos acoplamiento.

Negativas: mapping entre DTO, dominio y persistencia; riesgo de sobreabstracción si las interfaces se multiplican.

## Alternativas descartadas

- Eloquent dentro de entidades de dominio.
- Hexágono ceremonial para cada tabla.
- Servicios globales que concentran reglas.

