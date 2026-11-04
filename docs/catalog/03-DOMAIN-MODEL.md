# HOLAMIGO CORE — Modelo de dominios candidato

## Principio

Los nombres parecidos no crean una entidad común. El modelo usa **bounded contexts** y contratos de hechos. Un contexto puede conservar una referencia externa y un snapshot, pero no escribir el agregado propietario de otro contexto.

```mermaid
flowchart TB
  subgraph CRM[CRM — relación comercial]
    Customer[CustomerProfile]
    Contact[ContactRelation]
    Lead[Lead]
    Opp[Opportunity]
    Activity[Activity]
    Consent[Consent]
  end
  subgraph OMS[OMS — coordinación de órdenes]
    Order[Order]
    Fulfillment[FulfillmentPlan]
    Shipment[Shipment]
    Return[ReturnCase]
  end
  subgraph WMS[WMS — hechos físicos]
    Product[ItemReference]
    Location[Location]
    Stock[StockPosition]
    Reservation[Reservation]
    Count[CycleCount]
    Task[WarehouseTask]
  end
  subgraph ERP[ERP — hechos financieros]
    Cash[CashSession]
    CashMove[CashMovement]
    Payment[Payment]
    Purchase[PurchaseOrder]
    FinancialDoc[FinancialDocument]
    Reconciliation[Reconciliation]
  end
  Customer -. referencia .-> Order
  Order -. demanda .-> Reservation
  Reservation -. asignación .-> Task
  Shipment -. prueba/referencia .-> FinancialDoc
  Payment -. confirmación .-> Order
```

## Contextos, entidades y agregados candidatos

| Contexto | Entidades principales | Agregados candidatos | Propiedad/invariante que no se delega |
|---|---|---|---|
| CRM | perfil comercial, persona, relación, lead, oportunidad, actividad, consentimiento | `CustomerProfile`, `Opportunity`, `Consent` | identidad comercial, etapas de pipeline y permisos de contacto |
| OMS | orden, línea, promesa, plan de fulfillment, envío, devolución | `Order`, `FulfillmentPlan`, `ReturnCase` | versión de orden, elegibilidad de cambio y coordinación |
| WMS | producto referenciado, almacén, ubicación, stock, reserva, tarea, conteo | `StockPosition`, `Reservation`, `CycleCount` | saldo físico, reserva y confirmación de movimiento |
| ERP | sesión de caja, movimiento, pago, documento, compra, conciliación | `CashSession`, `Payment`, `FinancialDocument`, `PurchaseOrder` | posting financiero, período, reversión y conciliación |

### Objetos de valor transversales, no entidades universales

`Money(amount,currency)`, `Quantity(value,uom)`, `BusinessDate`, `ExternalReference(system,key)`, `CorrelationId`, `IdempotencyKey`, `Version`, `ActorRef`, `EvidenceRef` y `AddressSnapshot` pueden compartir representación/validación técnica. Su significado de negocio sigue siendo contextual: `Money` no decide impuestos; `Quantity` no decide disponibilidad.

## Eventos de dominio candidatos

| Evento | Propietario | Consumidores legítimos | No implica |
|---|---|---|---|
| `CashSessionClosed` | ERP | reporting/conciliación | que el banco esté conciliado |
| `PaymentPosted` | ERP | OMS, reporting | que la orden esté entregada |
| `ReceiptConfirmed` | WMS | ERP/OMS | que exista factura |
| `InventoryMovementConfirmed` | WMS | disponibilidad/reporting | movimiento de caja |
| `ReservationCreated/Released` | WMS | OMS | stock físicamente movido |
| `OrderValidated/Released` | OMS | WMS/ERP | factura o pago confirmado |
| `ShipmentDelivered` | OMS/carrier | ERP/CRM | devolución o cobro realizado |
| `ReturnReceived` | OMS/WMS | ERP | nota crédito aprobada |
| `OpportunityWon` | CRM | OMS/comercial | pedido aceptado |
| `ConsentRevoked` | CRM | comunicaciones/integraciones | borrado físico universal |

## Límites transaccionales

1. **Dentro de un agregado:** se valida y persiste atómicamente la invariante local. Ejemplo: no cerrar una sesión de caja sin conteo y autoridad.
2. **Entre contextos:** usar comando, evento, outbox/inbox, correlación e idempotencia. Ejemplo: OMS libera a WMS y espera `ack`/excepción; no comparte la transacción de base de datos.
3. **Hechos reversibles:** una reversión crea un hecho compensatorio enlazado; no muta el historial posteado.
4. **Read models:** CRM-007 puede proyectar pedidos/pagos referenciados, pero no se convierte en autoridad financiera.

## Dependencias dirigidas

```mermaid
flowchart LR
  CRM -->|referencia de identidad/consentimiento| OMS
  OMS -->|demanda y políticas| WMS
  WMS -->|disponibilidad y hechos físicos| OMS
  OMS -->|solicitudes financieras| ERP
  ERP -->|pago/documento confirmado| OMS
  WMS -->|recepción/movimiento| ERP
```

No se observa una necesidad de dependencia circular si cada lado publica contratos y conserva su ownership. Una dependencia circular aparecería si ERP escribe stock, WMS decide pagos, CRM cambia órdenes o OMS postea asientos.

## Casos de uso y reglas

Los casos de uso están catalogados en `01-FUNCTIONAL-CATALOG.md`. Las reglas C (por ejemplo FEFO, tolerancia de caja, crédito, sustitución o ventana de devolución) se mantienen dentro del contexto que las posee y reciben configuración D como entrada explícita.

## Hipótesis a validar

- [H] El producto maestro será una referencia compartida con ownership aún no decidido; no se debe crear un `Product` universal sin resolver identidad, UOM, precio y contabilidad.
- [H] La entidad legal/tercero contable puede ser distinta del perfil CRM y requiere contrato explícito.
- [H] La jurisdicción Colombia y la facturación DIAN pueden introducir un contexto fiscal separado del ERP operativo.
