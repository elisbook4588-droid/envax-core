# HOLAMIGO CORE — Mapa de procesos y casos de uso

## Lectura del mapa

El mapa conserva la jerarquía **sistema → dominio → proceso → subproceso → caso de uso**. Las funciones son las identificadas en `01-FUNCTIONAL-CATALOG.md`; una integración no transfiere la propiedad del proceso. `F` significa hecho confirmado por el contexto propietario; `R` significa referencia/snapshot.

```mermaid
flowchart LR
  CRM[CRM: relación comercial] -->|cliente/contacto R| OMS[OMS: pedido]
  OMS -->|validación financiera E| ERP[ERP: finanzas]
  OMS -->|demanda/promesa R| WMS[WMS: fulfillment]
  WMS -->|disponibilidad/hecho físico F| OMS
  ERP -->|pago/factura F| OMS
  OMS -->|entrega/devolución R| ERP
  CRM -->|actividad/seguimiento R| CRM
```

## ERP

| Dominio | Proceso | Subproceso | Casos de uso | Salida autoritativa |
|---|---|---|---|---|
| Caja | Operar caja | Turno | ERP-001, ERP-002 | sesión y movimiento de caja |
| Tesorería | Cobros/pagos | Aplicación | ERP-003 | pago autorizado/posteado |
| Tesorería | Conciliación | Match y diferencia | ERP-004 | conciliación o excepción |
| Finanzas | Documentos | Emisión y reversión | ERP-005, ERP-008 | documento/asiento y trazabilidad |
| Compras | Abastecimiento | Solicitud y orden | ERP-006 | compromiso de compra |
| Compras | Recepción financiera | Matching | ERP-007 | discrepancia o obligación aceptada |

```mermaid
flowchart TD
  A[ERP-001 Abrir caja] --> B[ERP-002 Registrar movimiento]
  B --> C[ERP-003 Registrar pago]
  C --> D[ERP-004 Conciliar]
  D --> E{Diferencia?}
  E -- No --> F[Cierre/conciliado]
  E -- Sí --> G[ERP-008 Revertir o ajustar]
  H[ERP-006 Orden de compra] --> I[ERP-007 Recibir y cotejar]
  I --> J[ERP-005 Emitir documento financiero]
```

## WMS

| Dominio | Proceso | Subproceso | Casos de uso | Salida autoritativa |
|---|---|---|---|---|
| Inventario | Configuración física | Ubicaciones | WMS-001 | ubicación elegible |
| Inbound | Recepción | Recibir y poner en ubicación | WMS-002, WMS-003 | recepción/putaway confirmados |
| Inventario | Control | Movimiento y conteo | WMS-004, WMS-006 | saldo/hecho físico o diferencia |
| Disponibilidad | Fulfillment | Reserva/asignación | WMS-005 | reserva, no movimiento físico |
| Preparación | Outbound | Picking/packing | WMS-007 | unidad lista para despacho |
| Operación | Excepciones | Investigación y resolución | WMS-008 | decisión con evidencia |

```mermaid
flowchart TD
  A[WMS-002 Recepción] --> B[WMS-003 Putaway]
  B --> C[Stock ubicado]
  C --> D[WMS-005 Reserva]
  D --> E[WMS-007 Picking]
  E --> F[WMS-007 Packing]
  E --> X[WMS-008 Excepción]
  C --> G[WMS-006 Conteo cíclico]
  G --> H{Diferencia aprobada?}
  H -- Sí --> I[WMS-004 Ajuste/movimiento]
  H -- No --> J[Reconteo/escalamiento]
```

## OMS

| Dominio | Proceso | Subproceso | Casos de uso | Salida autoritativa |
|---|---|---|---|---|
| Orden | Captura | Recepción y validación | OMS-001, OMS-002 | orden válida/rechazada |
| Orquestación | Promesa | Sourcing y asignación | OMS-003 | promesa por línea |
| Fulfillment | Liberación | Demanda para WMS | OMS-004 | release idempotente |
| Distribución | Entrega | Despacho, tracking y POD | OMS-005 | envío/entrega por línea |
| Devoluciones | Retorno | RMA, recepción y resolución | OMS-006 | retorno y resolución |
| Excepciones | Coordinación | Hold, retry y escalamiento | OMS-007 | decisión de coordinación |
| Orden | Cambios | Cancelación/modificación | OMS-008 | versión de orden |

```mermaid
stateDiagram-v2
  [*] --> DRAFT
  DRAFT --> RECEIVED: OMS-001
  RECEIVED --> VALIDATED: OMS-002
  VALIDATED --> PROMISED: OMS-003
  PROMISED --> RELEASED: OMS-004
  RELEASED --> FULFILLING: WMS confirma demanda
  FULFILLING --> DISPATCHED: OMS-005
  DISPATCHED --> DELIVERED: carrier/POD
  VALIDATED --> ON_HOLD: excepción
  FULFILLING --> PARTIAL: falta/sustitución
  DELIVERED --> RETURN_REQUESTED: OMS-006
  ON_HOLD --> CANCELLED: OMS-007/008
```

El diagrama es una vista de coordinación. Preparación, pago, facturación, entrega y devolución tienen ciclos propios; no deben colapsarse en `Order.status` universal.

## CRM

| Dominio | Proceso | Subproceso | Casos de uso | Salida autoritativa |
|---|---|---|---|---|
| Identidad | Relación | Cliente y contacto | CRM-001, CRM-002 | perfil/relación comercial |
| Prospección | Entrada | Lead y asignación | CRM-003 | lead trazable |
| Pipeline | Calificación | Oportunidad | CRM-004 | etapa y forecast comercial |
| Actividades | Ejecución | Seguimiento | CRM-005 | actividad/historial |
| Pipeline | Conversión | Ganada/perdida | CRM-006 | resultado comercial y referencia |
| Historial | Consulta | Vista consolidada | CRM-007 | read model con frescura |
| Privacidad | Preferencias | Consentimiento | CRM-008 | preferencia versionada |

```mermaid
flowchart TD
  A[CRM-003 Lead] --> B[CRM-004 Calificar oportunidad]
  B --> C[CRM-005 Seguimiento]
  C --> D{Resultado}
  D -- Perdida --> E[Motivo y cierre]
  D -- Ganada --> F[CRM-006 Conversión]
  F --> G[OMS-001 Pedido por contrato]
  A --> H[CRM-001 Cliente/CRM-002 Contacto]
  H --> I[CRM-008 Consentimiento]
```

## Coordinación y límites

1. CRM publica referencias/snapshots de identidad y consentimiento; OMS decide la orden.
2. OMS solicita promesa/reserva a WMS y recibe un resultado; WMS conserva la verdad física.
3. OMS solicita validaciones/pagos/documentos a ERP; ERP conserva la verdad financiera.
4. Cada integración debe aceptar duplicados, reintentos y estados pendientes; nunca asumir una transacción distribuida única.
5. Los casos excepcionales son parte del proceso, no una pantalla posterior: se modelan con causa, autoridad, evidencia y resolución.

## Trazabilidad

Las definiciones se basan en `docs/research/01-ERP.md` a `06-SOURCES.md` y en `docs/patterns/02-COMMON-PATTERNS.md`, `03-DOMAIN-SPECIFIC-RULES.md`, `04-REUSE-MATRIX.md` y `05-ARCHITECTURAL-IMPLICATIONS.md`. Las decisiones de política, impuestos, SLA y workflows concretos siguen pendientes de validación con HOLAMIGO.
