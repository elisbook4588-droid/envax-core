# HOLAMIGO CORE — Context map

## Context map propuesto

```mermaid
flowchart LR
  ID[Identity & Access]
  CAT[Catalog]
  CUS[Customers]
  ORD[Orders]
  INV[Inventory]
  CASH[Cash]
  AUD[Audit & Evidence]
  ID -->|actor, scope, permiso| CAT
  ID -->|actor, scope, permiso| CUS
  ID -->|actor, scope, permiso| ORD
  ID -->|actor, scope, permiso| INV
  ID -->|actor, scope, permiso| CASH
  CAT -->|ItemReference / CatalogPublished| INV
  CAT -->|ItemReference / CatalogPublished| ORD
  CUS -->|CustomerReference / Consent| ORD
  ORD -->|OrderDemand / release| INV
  INV -->|Availability / Reservation / PickFact| ORD
  ORD -->|PaymentRequest / FinancialRef| CASH
  CASH -->|PaymentResult / CashFact| ORD
  CAT -.->|publica hechos| AUD
  CUS -.->|publica hechos| AUD
  ORD -.->|publica hechos| AUD
  INV -.->|publica hechos| AUD
  CASH -.->|publica hechos| AUD
  ID -.->|publica accesos| AUD
```

**Leyenda:** flecha sólida = contrato de consulta/comando o evento de integración; flecha punteada = auditoría asíncrona/append-only. Identity es un proveedor de contexto de acceso, no un dueño de las reglas de los demás.

## Relaciones y patrones de integración

| Relación | Tipo DDD pragmático | Contrato | Owner aguas arriba | Riesgo controlado |
|---|---|---|---|---|
| Catalog → Inventory | Published Language / referencia | `ItemReference`, `CatalogVersionPublished` | Catalog | SKU inexistente o UOM inválida |
| Catalog → Orders | Published Language / snapshot | `SellableItemReference` | Catalog | pedido con descripción mutable |
| Customers → Orders | Customer-Supplier por contrato | `CustomerReference`, `ConsentSnapshot` | Customers | cliente CRM confundido con tercero contable |
| Orders → Inventory | Orquestación / comando | `OrderDemand`, `ReleaseRequest` | Orders coordina; Inventory decide físico | acoplar promesa con saldo |
| Inventory → Orders | evento de hecho | `AvailabilityResult`, `PickFact`, `StockException` | Inventory | orden que asume stock confirmado |
| Orders → Cash | comando/solicitud | `PaymentRequest`, `CashReference` | Orders solicita; Cash confirma | Cash dependiendo de POS |
| Cash → Orders | evento de hecho | `PaymentAuthorized`, `PaymentPosted`, `PaymentRejected` | Cash | pedido marcado pagado por HTTP 200 |
| Todos → Audit | Subscriber / evidencia | `AuditRecordInput` | contexto emisor del hecho | auditoría que modifica negocio |
| Identity → todos | ACL de autorización | `ActorContext`, `PermissionDecision` | Identity | roles codificados en cada módulo |

## Dependencias permitidas

```mermaid
graph TD
  Identity --> Catalog
  Identity --> Customers
  Identity --> Orders
  Identity --> Inventory
  Identity --> Cash
  Catalog --> Inventory
  Catalog --> Orders
  Customers --> Orders
  Orders --> Inventory
  Inventory --> Orders
  Orders --> Cash
  Cash --> Orders
  Catalog -.-> Audit
  Customers -.-> Audit
  Orders -.-> Audit
  Inventory -.-> Audit
  Cash -.-> Audit
  Identity -.-> Audit
```

La bidireccionalidad Orders–Inventory y Orders–Cash no es dependencia de código circular: son dos contratos dirigidos con ownership distinto. El contrato debe ser asíncrono o idempotente cuando haya riesgo de fallo parcial.

## Dependencias prohibidas

1. Catalog no importa `Order`, `CashSession`, `StockPosition` ni `CustomerProfile` para publicar un artículo.
2. Inventory no modifica `Order` ni `CashMovement`; responde con hechos o excepciones.
3. Orders no actualiza saldos de Inventory ni postea pagos; coordina y conserva snapshots.
4. Customers no decide si un pago es autorizado ni si hay stock.
5. Cash no recibe una dependencia de la interfaz POS; recibe comandos de negocio con referencia de origen.
6. Identity no se convierte en `Customer` ni almacena reglas de crédito, stock o caja.
7. Audit no es una librería que llama a repositorios de todos; recibe eventos/entradas y permanece append-only.

## Propietario de datos

| Dato | Propietario | Consumidores mediante |
|---|---|---|
| SKU, UOM, atributos, estado de catálogo | Catalog | referencia/versionado |
| Cantidad por ubicación/lote/condición | Inventory | query/evento con frescura |
| Reserva física y conteo | Inventory | referencia y resultado |
| Líneas, promesa, cancelación, devolución | Orders | eventos/contratos |
| Perfil comercial, contacto, consentimiento | Customers | snapshot con propósito |
| Sesión, movimiento, pago, conciliación | Cash | referencia/evento financiero |
| Usuario, organización, sede, permisos | Identity | contexto de actor/decisión |
| Registro de auditoría y evidencia | Audit | entrada append-only |

## Ejemplo: mismo dato, semántica distinta

`SiteId` de Identity puede limitar acceso; `WarehouseId` de Inventory ubica stock; `CashRegisterId` de Cash identifica una caja. Pueden relacionarse a una sede organizacional, pero no son el mismo agregado. Un `CustomerId` de Customers tampoco es un `UserId` de Identity.

## Criterio de extracción

Estos contextos pueden vivir inicialmente en un monolito modular. Se extraen a servicios separados sólo si volumen, disponibilidad, seguridad, equipos, proveedores o despliegue independiente justifican el costo de contratos y consistencia eventual.
