# HOLAMIGO CORE — Reglas de dependencias

## Regla base

Una dependencia sólo es válida si el consumidor necesita el contrato del owner. Importar una entidad, modelo Eloquent, migración o tabla de otro módulo para evitar diseñar un contrato es una violación.

## Matriz permitida

| Desde | Puede depender de | Forma permitida | No puede depender de |
|---|---|---|---|
| Identity | Shared técnico | actor context, permission decision | Customer, Order, Cash, Inventory |
| Catalog | Identity | actor/permiso y publicación | Orders, Inventory, Cash, Customers |
| Customers | Identity | actor/permiso | Orders para cambiar estado, Cash, Inventory |
| Inventory | Identity, Catalog, Orders | ItemReference, OrderDemand, AvailabilityResult | Cash, CustomerProfile mutable, Order aggregate |
| Orders | Identity, Catalog, Customers, Inventory, Cash | puertos y contratos | modelos/tablas/agregados ajenos |
| Cash | Identity, Orders, integraciones financieras | OrderReference, PaymentRequest, PaymentResult | POS UI, CustomerProfile, StockPosition |
| Audit | Shared técnico y entradas de todos | subscriber/append-only writer | cualquier agregado, autorización de negocio |
| Shared | dependencias técnicas mínimas | IDs, reloj, envelope, errores base | reglas de negocio |

La bidireccionalidad conceptual entre Orders e Inventory/Cash representa contratos dirigidos. No autoriza imports circulares en PHP.

## Capas

    Http -> Application -> Domain
    Infrastructure -> Application/Domain
    Domain -X-> Http, Infrastructure, Eloquent, Laravel
    Application -X-> Eloquent concreto, Request/Response HTTP

- Domain no importa Illuminate, Eloquent, SQL ni variables de entorno.
- Application conoce puertos y tipos de su módulo, no controllers ni modelos persistentes.
- Infrastructure implementa puertos y usa Laravel/Eloquent/PostgreSQL.
- Http traduce transporte a comandos/queries y resultados a Resources.

## Persistencia

1. Un repositorio sólo persiste agregados de su módulo.
2. Ningún módulo consulta el modelo Eloquent de otro.
3. Las migraciones sólo crean/modifican tablas de su owner.
4. Se prohíben FKs cross-module; las referencias se validan por contrato.
5. No hay app/Models global para entidades empresariales.
6. Read models cross-module se construyen en el consumidor y documentan fuente/frescura.
7. Las transacciones de base de datos protegen invariantes locales.

## Comunicación

- Síncrono sólo si la respuesta es necesaria antes de continuar.
- Asíncrono para hechos, integración, auditoría o trabajos reintentables.
- Todo comando distribuido lleva Idempotency-Key, Correlation-Id, versión observada y actor.
- Todo evento indica owner, versión, tiempo y referencia de agregado.
- Consumidores manejan duplicado, retraso, rechazo y needs-review.
- Un hecho no se publica antes del commit local durable.

## Autorización

1. Identity emite contexto de actor y permisos; el owner decide la validez de negocio.
2. Cashier no implica permiso para ajustar diferencias.
3. La autorización considera organización, sede, recurso y acción.
4. No se dispersan reglas con user.isAdmin().
5. Todo override, aprobación y acceso sensible deja auditoría.

## Shared

Se permiten EntityId, CorrelationId, IdempotencyKey, Clock, BusinessDate, envelope y error técnico base.

No se permiten BaseOrder, BaseCustomer, Movement, Transaction o StatusMachine genéricos, ni políticas de precio, stock, crédito, impuesto, aprobación o devolución.

## Pruebas de arquitectura

La suite debe bloquear Domain importando Laravel/Eloquent, módulos importando Domain/Infrastructure ajenos, migraciones cross-module, controllers que construyen modelos ajenos, eventos sin owner/version/correlation, comandos repetibles sin idempotencia y reglas de negocio en Shared.

Una excepción requiere ADR con motivo, owner, contrato, alternativa, tests y fecha de revisión.

