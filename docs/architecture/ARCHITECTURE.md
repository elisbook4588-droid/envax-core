# HOLAMIGO CORE — Arquitectura técnica

**Estado:** propuesta inicial para implementar una primera versión pequeña. No selecciona microservicios ni un framework nuevo.

## 1. Decisión ejecutiva

Holamigo Core comienza como un **monolito modular Laravel/PHP sobre PostgreSQL**, desplegado con Docker Compose, con APIs REST para frontends independientes. Los siete bounded contexts se representan como módulos internos: Identity, Catalog, Customers, Inventory, Orders, Cash y Audit.

Cada módulo protege sus invariantes y sus datos. Se usa arquitectura hexagonal de forma selectiva: los módulos con reglas relevantes e integraciones tienen puertos/adaptadores; los módulos CRUD simples no reciben capas ceremoniales sin una variación real.

Laravel se reutiliza para routing, container, autorización, validación HTTP, colas, eventos, HTTP client, testing y migraciones. PostgreSQL se usa para persistencia transaccional, índices y concurrencia.

No existe un BaseModel empresarial ni un Movement, Customer, Product u Order universal. No se comparten modelos Eloquent entre módulos, no se crean microservicios y no se introduce offline global.

## 2. Estructura de carpetas

    app/
    ├── Modules/
    │   ├── Identity/{Domain,Application,Infrastructure,Contracts}
    │   ├── Catalog/{Domain,Application,Infrastructure,Contracts}
    │   ├── Customers/{Domain,Application,Infrastructure,Contracts}
    │   ├── Inventory/{Domain,Application,Infrastructure,Contracts}
    │   ├── Orders/{Domain,Application,Infrastructure,Contracts}
    │   ├── Cash/{Domain,Application,Infrastructure,Contracts}
    │   └── Audit/{Domain,Application,Infrastructure,Contracts}
    ├── Shared/
    │   ├── Identity/{EntityId,CorrelationId,IdempotencyKey}
    │   ├── Time/{Clock,BusinessDate}
    │   ├── Contracts/{IntegrationMessage,ProblemDetails}
    │   └── Support/{Result,DomainException}
    ├── Http/{Middleware,Responses}
    └── Providers/
    bootstrap/
    config/
    database/
    ├── migrations/modules/{identity,catalog,customers,inventory,orders,cash,audit}
    └── seeders/
    routes/
    ├── api.php
    └── modules/{identity,catalog,customers,inventory,orders,cash,audit}.php
    tests/
    ├── Unit/Modules/{...}
    ├── Feature/Modules/{...}
    ├── Integration/Modules/{...}
    ├── Contract/Modules/{...}
    └── Architecture/
    docker-compose.yml

Shared contiene sólo primitives técnicos sin semántica empresarial. Si una clase decide crédito, stock, impuestos o estados de una orden, vuelve al módulo propietario.

### Forma interna de un módulo

    Modules/Inventory/
    ├── Domain/{Entities,ValueObjects,Events,Policies,Exceptions}
    ├── Application/{Commands,Queries,Handlers,Ports}
    ├── Infrastructure/{Database,Integrations,Http,Providers}
    ├── Contracts/{AvailabilityResult,InventoryEvents}

Domain no importa Laravel/Eloquent. Application orquesta casos de uso y puertos. Infrastructure implementa adapters. Http traduce transporte y errores, pero no decide invariantes.

## 3. Responsabilidad de módulos

| Módulo | Owner | Contrato principal |
|---|---|---|
| Identity | usuarios, organizaciones, sedes, roles y permisos | ActorContext, PermissionDecision |
| Catalog | SKU, UOM, atributos y versiones publicadas | ItemReference, CatalogVersionPublished |
| Customers | perfil comercial, contactos y consentimiento | CustomerReference, consent events |
| Inventory | ubicación, stock físico, reservas y conteos | AvailabilityResult, inventory facts |
| Orders | orden, líneas, promesa, fulfillment y retorno | OrderDemand, order facts |
| Cash | sesiones, movimientos, pagos y conciliación de caja | PaymentResult, cash facts |
| Audit | evidencia append-only y accesos | AuditRecordInput |

Facturación fiscal y contabilidad general quedan como capacidad futura o contexto separado; Cash no las absorbe por defecto.

## 4. Dependencias y comunicación

    Identity → Catalog, Customers, Inventory, Orders, Cash
    Catalog → Inventory, Orders
    Customers → Orders
    Orders ↔ Inventory
    Orders ↔ Cash
    Todos → Audit

1. Dentro del módulo, un handler invoca dominio y repositorios del mismo módulo.
2. Una consulta síncrona externa usa un puerto de lectura; nunca un modelo Eloquent ajeno.
3. Un comando entre módulos acepta accepted, pending, rejected o needs-review, con correlación e idempotencia.
4. Un hecho se publica después del commit local. Inicialmente puede usarse el dispatcher de eventos de Laravel; outbox/inbox se agrega cuando una integración necesite durabilidad.
5. Un read model cross-module documenta fuente, versión y frescura; no corrige al owner.
6. Un fallo parcial se modela como estado/excepción o compensación, no como rollback global ficticio.

## 5. Persistencia y migraciones

1. Cada módulo posee sus tablas y migraciones bajo database/migrations/modules/<module> o su proveedor.
2. Los modelos Eloquent viven en Infrastructure/Database/Models.
3. Las claves primarias usan UUID o ULID, una sola política documentada durante bootstrap.
4. Las tablas propias pueden usar FKs locales. Para otro módulo se guarda *_ref o *_external_id; no se crea FK cross-module.
5. Las migraciones son aditivas y los cambios incompatibles exigen versión y migración explícita.
6. Constraints protegen invariantes mecánicas; las reglas dependientes del estado viven en Domain/Application.

## 6. Contratos REST

- Base /api/v1; recursos por módulo: /catalog/items, /inventory/cycle-counts, /orders, /customers y /cash/sessions.
- Payloads como DTOs/Resources versionados, nunca serialización directa de Eloquent.
- Comandos repetibles aceptan Idempotency-Key, X-Correlation-Id y, cuando aplica, If-Match.
- Errores con Problem Details: tipo, título, status, detalle, instancia, código de dominio, correlación y campos.
- 202 significa pendiente; 409 conflicto; 422 validación de negocio; 403 autorización; 404 ausencia en el contexto.
- OpenAPI describe contratos públicos y ejemplos de pendiente, rechazo, duplicado y excepción.

## 7. Eventos e integraciones

Envelope mínimo: eventId, eventType, eventVersion, occurredAt, context, aggregateRef, correlationId, causationId, actorRef y data.

- Eventos de dominio internos: clases PHP del módulo y listeners locales.
- Eventos de integración: contratos estables publicados por el owner.
- Jobs Laravel: sólo trabajo asíncrono con retry y resultado observable.
- HTTP Client de Laravel: adapters en Infrastructure con timeout, retry limitado, logging seguro y fakes.
- Outbox/inbox: sólo cuando un hecho deba sobrevivir a una caída entre commit y entrega o exista integración externa real.

## 8. Estrategia de pruebas

| Nivel | Prueba |
|---|---|
| Unit/domain | invariantes, value objects, políticas y transiciones |
| Application | caso de uso, autorización, idempotencia y puertos |
| Feature/API | rutas, auth, validación, serialización y códigos HTTP |
| Integration | repositorios, migraciones, colas y adapters reales contra PostgreSQL |
| Contract | compatibilidad de payload/evento entre módulos |
| Architecture | imports, ownership de módulos y ausencia de Eloquent en Domain |
| Offline/replay | duplicados, orden tardío, conflicto y resolución |

Cada módulo prueba rechazo, duplicado, reintento y reversión cuando aplique.

## 9. Versionado y extensión

- API major en URL (v1); cambios aditivos son compatibles; removals requieren nueva versión.
- Eventos llevan eventVersion; consumidores toleran campos desconocidos.
- Migraciones y contratos se versionan en el repositorio.
- Nuevas capacidades se agregan al owner; no se edita Shared para resolver una sola necesidad.
- Un seam nuevo requiere una variación real o un segundo adapter.

## 10. Primera versión pequeña

1. Foundation: Identity mínimo, actor/sede, permisos, correlación, idempotencia y Audit append-only.
2. Inventario cíclico: Catalog read-only más Inventory de ubicación, snapshot, conteo, diferencia aprobada y ajuste.
3. Arqueo: Cash session, movimientos, cierre con diferencia y reversión.
4. Pedido básico: Orders captura/valida/libera, consulta Catalog, solicita disponibilidad a Inventory y registra resultado Cash.

Fuera de V1: contabilidad general, fiscalidad completa, multi-carrier, promociones, CRM pipeline completo, MRP, forecasting, microservicios y offline de pagos.

## 11. Referencias

- https://laravel.com/framework/docs/13.x/releases
- https://laravel.com/docs/13.x/container
- https://laravel.com/docs/13.x/events
- https://laravel.com/docs/13.x/queues
- https://laravel.com/docs/13.x/testing
- https://www.rfc-editor.org/rfc/rfc9457.html
- DOMAIN-MODEL.md, CONTEXT-MAP.md y DOMAIN-EVENTS.md

