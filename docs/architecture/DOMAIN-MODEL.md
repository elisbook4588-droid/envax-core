# HOLAMIGO CORE — Mapa de dominios con DDD pragmático

## Alcance y decisión de modelado

Este documento transforma el catálogo funcional en límites de dominio candidatos. No selecciona todavía monolito modular, microservicios ni Laravel como arquitectura final. La unidad de diseño es el **bounded context**, no la tabla ni el módulo de navegación.

Principios adoptados:

1. Un dato tiene un propietario semántico; los demás contextos reciben referencias, snapshots o hechos.
2. Un agregado protege invariantes locales y no se usa como DTO compartido.
3. Las dependencias entre contextos pasan por contratos y eventos; no por escritura de tablas ajenas.
4. La infraestructura transversal se reutiliza como capacidad, no como modelo empresarial universal.
5. `Customer`, `Product`, `Movement`, `Order` y `User` no significan lo mismo en todos los contextos.

## Bounded contexts

| Contexto | Responsabilidad | No es responsable de | Datos propietarios |
|---|---|---|---|
| **Catalog** | Definir artículos vendibles/almacenables, SKU, UOM, clasificación y ciclo de vida del catálogo. | Existencia física, reservas, pedidos, pagos o identidad de personas. | `CatalogItem`, `SKU`, `UOM`, `CatalogVersion`, atributos. |
| **Inventory** | Representar hechos físicos de almacenes: ubicaciones, saldos, movimientos, reservas operativas y conteos. | Precio, factura, caja o relación comercial. | `Warehouse`, `Location`, `StockPosition`, `InventoryMovement`, `Reservation`, `CycleCount`. |
| **Orders** | Capturar y coordinar órdenes, líneas, promesas, fulfillment, envíos, cambios y devoluciones. | Posting contable, saldo físico, maestro de producto o credenciales. | `Order`, `OrderLine`, `FulfillmentPlan`, `Shipment`, `ReturnCase`. |
| **Customers** | Gestionar relación comercial, clientes, contactos, leads, oportunidades, actividades y consentimientos. | Tercero contable, autorización de usuario, inventario o estado de una orden. | `CustomerProfile`, `ContactRelation`, `Lead`, `Opportunity`, `Activity`, `Consent`. |
| **Cash** | Operar sesiones de caja, movimientos, pagos, conciliación y reversiones financieras de caja. | UI POS, pedido completo, stock o identidad comercial. | `CashSession`, `CashMovement`, `Payment`, `Reconciliation`, `CashAdjustment`. |
| **Identity** | Autenticación, usuarios, organizaciones, sedes, membresías, roles, permisos y alcance de acceso. | Cliente comercial, contacto, autoridad financiera o propiedad de inventario. | `UserAccount`, `Organization`, `Site`, `Membership`, `RoleAssignment`, `PermissionGrant`. |
| **Audit** | Registrar evidencia inmutable de acciones, decisiones, cambios, correlaciones y accesos. | Corregir estados de negocio, aprobar operaciones o ser el sistema de registro. | `AuditRecord`, `EvidenceReference`, `AccessRecord`, `CorrelationTrace`. |

### Observación sobre dominios futuros

Facturación fiscal, contabilidad general, compras y pagos bancarios pueden requerir un contexto **Finance/Fiscal** separado de Cash. En esta fase `Cash` cubre la capacidad solicitada de caja; no se debe interpretar como todo el ERP.

## Entidades, objetos de valor y agregados

### Catalog

- **Entidades:** `CatalogItem`, `SKU`, `ItemClassification`, `CatalogVersion`.
- **Objetos de valor:** `SKUCode`, `ItemName`, `UOM`, `Barcode`, `ProductAttributes`, `CatalogStatus`.
- **Agregados candidatos:** `CatalogItem` como raíz si sus SKUs y atributos deben publicarse juntos; `CatalogVersion` separado si la publicación es masiva/versionada.
- **Invariantes:** un SKU es único dentro del alcance definido; una UOM debe ser válida; un artículo retirado no se publica como vendible sin transición explícita; una versión publicada es inmutable para consumidores.
- **Casos de uso:** crear/editar artículo, asociar SKU/UOM, publicar versión, retirar artículo, consultar referencia.

### Inventory

- **Entidades:** `Warehouse`, `Location`, `StockPosition`, `Reservation`, `WarehouseTask`, `CycleCount`, `InventoryMovement`.
- **Objetos de valor:** `Quantity`, `UOM`, `LotNumber`, `SerialNumber`, `StockCondition`, `LocationCode`, `InventoryReason`.
- **Agregados candidatos:** `StockPosition` para saldo por SKU/ubicación/lote/condición; `CycleCount` para observación y aprobación; `Reservation` para compromiso de disponibilidad.
- **Invariantes:** un movimiento confirmado tiene origen/destino o motivo tipado; no se ajusta un saldo sin trazabilidad; una reserva no es movimiento físico; una diferencia de conteo puede requerir aprobación; ubicación y lote deben ser elegibles.
- **Casos de uso:** definir ubicación, recibir, mover, reservar, contar, aprobar diferencia, liberar excepción.

### Orders

- **Entidades:** `Order`, `OrderLine`, `FulfillmentPlan`, `Shipment`, `ReturnCase`, `OrderException`.
- **Objetos de valor:** `OrderNumber`, `OrderLineId`, `AddressSnapshot`, `MoneySnapshot`, `OrderChannel`, `PromiseDate`, `OrderReason`.
- **Agregados candidatos:** `Order` como raíz de sus líneas y cambios; `FulfillmentPlan` separado si su ciclo se coordina de forma independiente; `ReturnCase` separado para devoluciones posteriores.
- **Invariantes:** una orden capturada conserva versión y origen; cada línea puede tener fulfillment distinto; pedido no equivale a factura; no se cancela lo entregado sin flujo de retorno; una liberación a Inventory es idempotente.
- **Casos de uso:** capturar, validar, prometer, liberar, cancelar/modificar por línea, coordinar entrega, registrar devolución, resolver excepción.

### Customers

- **Entidades:** `CustomerProfile`, `Person`, `ContactRelation`, `Lead`, `Opportunity`, `Activity`, `Consent`.
- **Objetos de valor:** `CustomerRef`, `Email`, `Phone`, `CommunicationChannel`, `PipelineStage`, `ConsentPurpose`, `ContactRole`.
- **Agregados candidatos:** `CustomerProfile`, `Opportunity` y `Consent`; `ContactRelation` puede ser entidad del perfil si sus cambios deben ser consistentes con la cuenta.
- **Invariantes:** un cliente CRM no es automáticamente tercero contable; consentimiento tiene propósito, fuente y vigencia; una oportunidad no es pedido confirmado; merge de identidad requiere autoridad y auditoría.
- **Casos de uso:** registrar cliente/contacto, capturar lead, calificar oportunidad, registrar actividad, convertir oportunidad, consultar historial, gestionar consentimiento.

### Cash

- **Entidades:** `CashSession`, `CashMovement`, `Payment`, `Reconciliation`, `CashAdjustment`.
- **Objetos de valor:** `Money`, `Currency`, `PaymentMethod`, `CashReason`, `ExternalPaymentRef`, `Tolerance`.
- **Agregados candidatos:** `CashSession` para apertura, conteo y cierre; `Payment` para autorización/posting; `Reconciliation` para extracto y diferencias.
- **Invariantes:** una sesión no se cierra sin conteo y autoridad; un movimiento posteado no se edita destructivamente; una reversión referencia el original; conciliación no reescribe el hecho externo; caja puede referenciar una venta sin depender de la interfaz que la originó.
- **Casos de uso:** abrir/cerrar caja, registrar entrada/salida, registrar pago, conciliar, revertir/ajustar.

### Identity

- **Entidades:** `UserAccount`, `Organization`, `Site`, `Membership`, `RoleAssignment`, `PermissionGrant`, `ServicePrincipal`.
- **Objetos de valor:** `UserId`, `OrganizationId`, `SiteId`, `RoleCode`, `PermissionCode`, `Scope`, `CredentialRef`.
- **Agregados candidatos:** `Organization` para estructura y sedes; `UserAccount` para identidad autenticable; `Membership` o `RoleAssignment` separado si tiene ciclo y auditoría propios.
- **Invariantes:** un permiso efectivo depende de actor, organización, sede, recurso y acción; revocar acceso debe impedir nuevas acciones; el usuario autenticado no equivale a cliente comercial; la identidad no decide reglas financieras.
- **Casos de uso:** registrar usuario, asociar organización/sede, asignar rol, revocar permiso, autenticar, emitir contexto de actor.

### Audit

- **Entidades:** `AuditRecord`, `AccessRecord`, `EvidenceReference`, `CorrelationTrace`.
- **Objetos de valor:** `ActorRef`, `ActionCode`, `ResourceRef`, `BeforeAfterSnapshot`, `Reason`, `OccurredAt`, `SourceDevice`.
- **Agregados candidatos:** `AuditRecord` append-only; `CorrelationTrace` puede agrupar registros sin modificar los hechos originales.
- **Invariantes:** un registro no se actualiza para ocultar un cambio; contiene actor, acción, recurso, tiempo, correlación y resultado; la auditoría no autoriza ni revierte; el acceso a datos sensibles también deja evidencia.
- **Casos de uso:** anexar evidencia, registrar cambio, registrar acceso, consultar traza autorizada, exportar evidencia retenible.

## Eventos de dominio principales

| Contexto | Eventos | Consumidores posibles |
|---|---|---|
| Catalog | `CatalogItemPublished`, `CatalogItemRetired`, `CatalogVersionPublished` | Orders, Inventory, reporting |
| Inventory | `StockPositionChanged`, `InventoryMovementConfirmed`, `ReservationCreated`, `ReservationReleased`, `CycleCountPosted` | Orders, Audit, reporting |
| Orders | `OrderCaptured`, `OrderValidated`, `OrderReleased`, `OrderCancelled`, `ShipmentDispatched`, `ShipmentDelivered`, `ReturnRequested`, `ReturnReceived` | Inventory, Cash, Customers, Audit |
| Customers | `CustomerRegistered`, `ContactChanged`, `OpportunityWon`, `ActivityCompleted`, `ConsentGranted`, `ConsentRevoked` | Orders, comunicaciones, Audit |
| Cash | `CashSessionOpened`, `CashMovementPosted`, `PaymentAuthorized`, `PaymentPosted`, `CashSessionClosed`, `ReconciliationCompleted`, `CashMovementReversed` | Orders, reporting, Audit |
| Identity | `UserCreated`, `MembershipGranted`, `RoleAssigned`, `AccessRevoked` | todos como autorización, Audit |
| Audit | `AuditRecordAppended` | reporting/retención; no gobierna dominios |

## Propietario y dependencia permitida

| Contexto consumidor | Puede consultar/recibir | No puede hacer |
|---|---|---|
| Catalog | Identidad técnica y configuración de publicación | depender de Orders, Inventory o Cash para definir un artículo |
| Inventory | referencias de Catalog; demandas de Orders; actor de Identity | cambiar precio, factura, cliente o pago |
| Orders | referencias/snapshots de Catalog y Customers; resultados de Inventory y Cash | escribir stock, modificar cliente, postear caja o crear factura directamente |
| Customers | actor de Identity; referencias de Orders para historial | decidir crédito, existencia o estado financiero |
| Cash | actor de Identity; referencia de Order/venta; proveedor bancario | depender de UI POS o modificar la orden propietaria |
| Identity | datos propios de organización y acceso | representar cliente comercial o aprobar una operación financiera |
| Audit | eventos y comandos de todos los contextos | ser llamado para validar una invariante o editar el agregado |

## Cuestiones pendientes

- ¿Catalog será dueño también de precios/listas o habrá un contexto Pricing/Finance?
- ¿El `Site` de Identity representa sede organizacional, almacén físico, caja o relaciones distintas?
- ¿La reserva pertenece siempre a Inventory o Orders puede tener una promesa sin reserva?
- ¿Qué eventos son hechos internos y cuáles contratos de integración externos?
- ¿Qué retención y evidencia exige la jurisdicción colombiana para Cash, Audit y documentos fiscales?

Referencias: `docs/catalog/01-FUNCTIONAL-CATALOG.md`, `03-DOMAIN-MODEL.md`, `04-DATA-DICTIONARY.md`, `05-CROSS-DOMAIN-MATRIX.md`, `06-MICROAPP-COMPOSITION.md`, `docs/patterns/03-DOMAIN-SPECIFIC-RULES.md` y `05-ARCHITECTURAL-IMPLICATIONS.md`.
