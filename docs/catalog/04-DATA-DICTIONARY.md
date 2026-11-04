# HOLAMIGO CORE — Diccionario de datos conceptual

## Convención

`Owner` indica el contexto que puede cambiar la semántica del dato. `Ref` es una referencia estable; `Snap` es una copia contextual con fecha/versión; `Fact` es un hecho confirmado. Un campo compartido no convierte automáticamente a sus entidades en un agregado compartido.

## Identidad y trazabilidad

| Concepto | Definición | Owner | Tipo | Reglas mínimas | Usado por |
|---|---|---|---|---|---|
| `ContextId` | Identificador del contexto/tenant/empresa, pendiente de forma final | transversal | Ref | alcance explícito; no mezclar empresas | todos |
| `EntityId` | ID interno estable del agregado en su contexto | local | ID | no reutilizar; no usar como ID externo | owner |
| `ExternalReference` | par sistema/clave externa | contexto receptor | Ref | sistema, clave, versión/correlación | integraciones |
| `CorrelationId` | agrupa una operación distribuida | transversal | VO | conservar en reintentos | todos |
| `IdempotencyKey` | evita duplicar una intención/comando | contexto receptor | VO | misma clave + payload incompatible = error | OMS/ERP/WMS |
| `EvidenceRef` | referencia a documento, foto, respuesta o auditoría | contexto que registra | Ref | integridad y retención según política | todos |
| `Version` | versión de agregado/snapshot/contrato | owner | VO | concurrencia optimista | todos |

## ERP

| Entidad/dato | Campos conceptuales | Owner | Estado/relación | No confundir con |
|---|---|---|---|---|
| `CashSession` | caja, actor, apertura, fondo, moneda, cierre, diferencia | ERP | open/count/closed | cuenta bancaria |
| `CashMovement` | tipo, importe, moneda, medio, motivo, referencia, actor | ERP | posted/reversed | `InventoryMovement` |
| `Payment` | pagador, importe, medio, autorización, aplicación, referencia | ERP | initiated/posted/voided | pedido aceptado |
| `FinancialDocument` | número, líneas snapshot, impuestos, período, asiento, estado fiscal | ERP/fiscal pendiente | draft/issued/posted/credited | `Order` |
| `PurchaseOrder` | proveedor, líneas, precio, términos, aprobación, versión | ERP | draft/approved/closed | recepción física |
| `Reconciliation` | extracto, líneas, criterio, match, diferencia, evidencia | ERP | open/reconciled/exception | pago nuevo |

## WMS

| Entidad/dato | Campos conceptuales | Owner | Estado/relación | No confundir con |
|---|---|---|---|---|
| `Warehouse` | código, zona, calendario, capacidades | WMS | active/blocked | empresa legal |
| `Location` | almacén, zona, capacidad, restricciones | WMS | active/blocked/retired | dirección de entrega |
| `StockPosition` | SKU, ubicación, lote/serie, cantidad, UOM, condición | WMS | available/hold/quarantine | saldo contable |
| `InventoryMovement` | origen, destino, cantidad, motivo, actor, correlación | WMS | proposed/confirmed/reversed | movimiento de caja |
| `Reservation` | demanda, SKU, cantidad, prioridad, fuente, expiración | WMS/OMS por contrato | requested/reserved/consumed | movimiento físico |
| `CycleCount` | plan, ubicación, esperado, observado, diferencia, aprobación | WMS | planned/review/posted | auditoría financiera |
| `WarehouseTask` | tipo, unidad, origen/destino, operario, secuencia | WMS | assigned/in-progress/confirmed | pedido OMS |

## OMS

| Entidad/dato | Campos conceptuales | Owner | Estado/relación | No confundir con |
|---|---|---|---|---|
| `Order` | canal, cliente ref, líneas, dirección snapshot, precio snapshot, versión | OMS | received/validated/released/cancelled | factura |
| `OrderLine` | SKU ref, cantidad, precio snapshot, promesa, fulfillment | OMS | por línea | saldo WMS |
| `FulfillmentPlan` | fuente, prioridad, promesa, reserva ref, versión | OMS | promised/allocated/partial | reserva física |
| `Shipment` | paquetes, carrier, tracking, fechas, POD | OMS/integración carrier | dispatched/delivered/failed | factura |
| `ReturnCase` | orden, líneas, motivo, autorización, condición, resolución | OMS | requested/received/resolved | nota crédito |
| `OrderException` | causa, contexto, política, decisión, autoridad | OMS | open/resolved/escalated | error técnico sin contexto |

## CRM

| Entidad/dato | Campos conceptuales | Owner | Estado/relación | No confundir con |
|---|---|---|---|---|
| `CustomerProfile` | identidad comercial, segmentos, canales, origen | CRM | prospect/active/inactive | tercero contable |
| `ContactRelation` | persona, cuenta, rol, canal, vigencia | CRM | active/inactive | usuario autenticado |
| `Lead` | fuente, interés, asignado, consentimiento, motivo | CRM | new/qualified/disqualified | pedido |
| `Opportunity` | etapa, valor estimado, probabilidad, próxima acción | CRM | open/won/lost | ingreso realizado |
| `Activity` | tipo, sujeto, responsable, fecha, resultado | CRM | planned/done/overdue | evento de dominio confirmado |
| `Consent` | sujeto, propósito, canal, fuente, vigencia, revocación | CRM/privacidad | granted/refused/revoked | permiso de sistema |

## Contratos y snapshots

| Contrato conceptual | Emisor | Receptor | Contenido mínimo | Freshness/consistencia |
|---|---|---|---|---|
| `CustomerReference` | CRM | OMS/ERP | ID externo, nombre snapshot, dirección autorizada, consentimiento relevante | snapshot versionado |
| `OrderDemand` | OMS | WMS | order/line ref, SKU ref, cantidad, fecha, prioridad, correlación | idempotente; no es reserva |
| `AvailabilityResult` | WMS | OMS | fuente, cantidad, lote/política, expiración, versión | puede quedar obsoleto |
| `PaymentResult` | ERP/proveedor | OMS | payment ref, estado, importe, moneda, correlación | autoritativo ERP |
| `ShipmentFact` | carrier/WMS/OMS | OMS/ERP/CRM | shipment ref, estado, timestamp, evidencia | eventos posiblemente tardíos |
| `FinancialDocumentReference` | ERP | OMS/CRM | número, estado, totales snapshot, ref legal | no permite mutación externa |

## Datos sensibles y auditoría

Identidad, contacto, consentimiento, medios de pago, documentos fiscales, pruebas de entrega y ajustes necesitan clasificación, minimización, retención, acceso por rol y bitácora. La lista exacta de datos personales, retención y autoridad fiscal queda pendiente en `08-OPEN-QUESTIONS.md`; no se asume que una tabla compartida sea un contrato de privacidad.
