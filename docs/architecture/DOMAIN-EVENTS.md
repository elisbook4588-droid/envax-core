# HOLAMIGO CORE — Eventos de dominio y flujos

## Convenciones

Un evento de dominio es un hecho que el contexto propietario confirma. Un evento de integración es ese hecho transportado a otro contexto. Ambos llevan `eventId`, `eventType`, `eventVersion`, `occurredAt`, `context`, `aggregateRef`, `correlationId`, `causationId`, `actorRef` y `schema/data`. El consumidor debe ser idempotente y no asumir orden global.

## Catálogo de eventos

| Evento | Owner | Se publica cuando | Consumidores | No significa |
|---|---|---|---|---|
| `CatalogItemPublished` | Catalog | versión publicable confirmada | Orders, Inventory | que haya stock o precio |
| `CatalogItemRetired` | Catalog | retiro confirmado | Orders, Inventory | cancelar órdenes existentes automáticamente |
| `CustomerRegistered` | Customers | perfil comercial creado | Orders, Audit | crear tercero contable |
| `ConsentGranted` / `ConsentRevoked` | Customers | preferencia confirmada | comunicaciones, Orders | autenticar usuario |
| `OpportunityWon` | Customers | oportunidad cerrada ganada | Orders, reporting | pedido aceptado |
| `UserCreated` | Identity | cuenta creada | todos, Audit | cliente comercial |
| `MembershipGranted` / `AccessRevoked` | Identity | alcance de acceso cambiado | gateways/contextos | aprobación de negocio |
| `StockPositionChanged` | Inventory | saldo físico confirmado | Orders, reporting | cambio de caja |
| `InventoryMovementConfirmed` | Inventory | movimiento posteado | Orders, Audit | factura o pago |
| `ReservationCreated` / `ReservationReleased` | Inventory | compromiso de disponibilidad cambiado | Orders | movimiento físico |
| `CycleCountPosted` | Inventory | conteo y ajuste aprobados | Audit, reporting | conciliación contable |
| `OrderCaptured` | Orders | pedido aceptado como intención | Customers, Cash, Inventory | orden validada |
| `OrderValidated` | Orders | reglas de orden pasaron | Inventory, Cash | pago o stock confirmado |
| `OrderReleased` | Orders | demanda enviada con correlación | Inventory | picking terminado |
| `OrderCancelled` | Orders | cancelación autorizada | Inventory, Cash | reversión financiera automática |
| `ShipmentDispatched` / `ShipmentDelivered` | Orders/carrier | carrier/WMS confirma hecho | Customers, Cash | factura cobrada |
| `ReturnRequested` / `ReturnReceived` | Orders | retorno autorizado/recibido | Inventory, Cash, Customers | nota crédito aprobada |
| `CashSessionOpened` / `CashSessionClosed` | Cash | sesión de caja confirmada | Audit, reporting | banco conciliado |
| `CashMovementPosted` | Cash | movimiento registrado | Audit, reporting | movimiento de inventario |
| `PaymentAuthorized` / `PaymentPosted` | Cash/proveedor | autorización/posting confirmado | Orders, Audit | orden entregada |
| `CashMovementReversed` | Cash | compensación confirmada | Orders/reporting | borrado del movimiento original |
| `ReconciliationCompleted` | Cash | match/diferencias cerrados | Audit, reporting | corrección del extracto externo |
| `AuditRecordAppended` | Audit | evidencia aceptada | retención/reporting | autorización o transición de negocio |

## Contrato mínimo y errores

```json
{
  "eventId": "stable-event-id",
  "eventType": "InventoryMovementConfirmed",
  "eventVersion": 1,
  "occurredAt": "source-time",
  "context": "inventory",
  "aggregateRef": {"type": "InventoryMovement", "id": "...", "version": 3},
  "correlationId": "...",
  "causationId": "...",
  "actorRef": {"type": "user", "id": "..."},
  "data": {"...": "context-specific"}
}
```

Estados de entrega recomendados: `accepted`, `duplicate`, `pending`, `rejected`, `needs-review`. Un error de transporte no equivale a rechazo de negocio. Un consumidor registra su checkpoint y puede reintentar sin duplicar el efecto.

## Flujo de pedido

```mermaid
sequenceDiagram
  participant C as Customers
  participant O as Orders
  participant I as Inventory
  participant K as Cash
  participant A as Audit
  C-->>O: CustomerReference + ConsentSnapshot
  O->>O: OrderCaptured
  O->>O: validar líneas, precio, canal y política
  O-->>A: AuditRecordAppended(OrderCaptured/Validated)
  O->>K: PaymentRequest (si aplica)
  K-->>O: PaymentAuthorized/Rejected
  O->>I: OrderDemand / ReservationRequest
  I-->>O: ReservationCreated o StockException
  O->>I: OrderReleased
  I-->>O: PickFact / StockException
  O-->>C: Shipment/estado de entrega
```

El flujo no tiene una transacción global. Si Cash confirma y Inventory rechaza, Orders pasa a una excepción definida; no inventa stock ni borra el pago.

## Flujo de arqueo de caja

```mermaid
flowchart TD
  A[CashSessionOpened] --> B[CashMovementPosted]
  B --> C[Conteo físico]
  C --> D{Diferencia dentro de política?}
  D -- Sí --> E[CashSessionClosed]
  D -- No --> F[CashAdjustmentRequested]
  F --> G{Aprobado?}
  G -- Sí --> H[CashMovementReversed/Adjusted]
  H --> E
  G -- No --> I[Exception / investigación]
  E --> J[ReconciliationCompleted o pendiente]
```

Cerrar caja no asegura que el banco esté conciliado; son eventos distintos. Una reversión agrega un hecho compensatorio enlazado al original.

## Flujo de inventario

```mermaid
flowchart TD
  A[CatalogItemPublished] --> B[Receipt/StockPosition creada]
  B --> C[InventoryMovementConfirmed]
  C --> D[CycleCount planificado]
  D --> E[Observación offline/online]
  E --> F{Diferencia?}
  F -- No --> G[CycleCountPosted]
  F -- Sí --> H[Recount/Approval]
  H --> I[InventoryMovementConfirmed de ajuste]
  I --> G
  C --> J[ReservationCreated]
  J --> K[Pick/Pack fact]
```

Un `CycleCountPosted` puede producir un movimiento de ajuste, pero no es un evento contable de caja. Un `ReservationCreated` tampoco modifica por sí solo la posición física.

## Flujo de devolución

```mermaid
sequenceDiagram
  participant O as Orders
  participant I as Inventory
  participant K as Cash
  O->>O: ReturnRequested
  O->>I: ReturnDemand/recepción
  I-->>O: ReturnReceived + condición
  O->>O: decidir reemplazo, rechazo o crédito
  O->>K: Credit/RefundRequest (si aplica)
  K-->>O: RefundPosted o pendiente
```

Devolución física, reemplazo, nota crédito y reembolso son eventos coordinados distintos. La política final queda pendiente de jurisdicción y negocio.

## Reglas de publicación

1. Publicar después del commit local o usar un mecanismo equivalente que impida anunciar un hecho revertido.
2. No publicar PII completa si un identificador o snapshot mínimo alcanza.
3. No enviar credenciales, tokens ni modelos ORM en eventos.
4. Versionar esquema y mantener consumidores compatibles o migrados explícitamente.
5. Conservar correlación y causalidad para reconstruir una orden, arqueo o conteo.
6. Auditar publicación, recepción, aplicación, rechazo y replay cuando el evento sea operacionalmente relevante.

## Decisiones pendientes

- Transporte final: HTTP, webhook, cola o broker por relación.
- Retención y deduplicación de eventos por contexto.
- Garantías de orden por agregado y estrategia de replay.
- Registro de eventos como outbox, tabla local o plataforma externa.
- Tratamiento fiscal/contable de devoluciones, reembolsos y pagos parciales.
