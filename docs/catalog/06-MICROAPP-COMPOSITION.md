# HOLAMIGO CORE — Composición conceptual de microapps

La composición se realiza mediante capacidades y contratos, no copiando agregados ni creando un dominio gigante. Los diagramas muestran coordinación; cada contexto conserva sus transacciones.

## Microapp A — Arqueo de caja con capacidades financieras

### Alcance

Funciones: ERP-001 abrir/cerrar sesión, ERP-002 registrar movimientos, ERP-003 registrar pago, ERP-004 conciliar y ERP-008 revertir/ajustar. Capacidades A/B: identidad de actor, permisos, correlación, idempotencia, auditoría y read model de diferencias.

```mermaid
sequenceDiagram
  participant C as Cajero
  participant A as Microapp Arqueo
  participant E as ERP financiero
  participant B as Banco/proveedor
  C->>A: abrir sesión y contar fondo
  A->>E: crear CashSession
  C->>A: registrar movimientos
  A->>A: validar suma y evidencia
  A->>E: postear movimientos idempotentes
  A->>B: consultar extracto (online)
  B-->>A: líneas externas
  A->>E: proponer conciliación/diferencia
  E-->>A: resultado autoritativo
```

- **Reglas nuevas de la microapp:** tolerancia de diferencia, cortes parciales, dispositivo, modo offline y política de aprobación; son configuración D salvo invariantes de ERP.
- **Datos compartidos:** `CashSessionRef`, `CashMovementIntent`, `PaymentResult`, `ReconciliationRef`; nunca tablas financieras mutables.
- **Offline:** capturar movimientos y conteo con claves idempotentes; no confirmar posting, conciliación bancaria ni cierre autoritativo hasta sincronizar.
- **Conflictos:** doble cierre, sesión abierta en otro dispositivo, misma clave con payload distinto, período cerrado, movimiento externo tardío. Resolver con versión y supervisor, no con último write wins ciego.

## Microapp B — Inventario cíclico con capacidades WMS

### Alcance

Funciones: WMS-001 ubicación, WMS-004 movimiento/ajuste, WMS-006 conteo y WMS-008 excepción. Usa A/B de auditoría, evidencia, tareas, permisos, sincronización y read models.

```mermaid
sequenceDiagram
  participant S as Supervisor
  participant A as Microapp Conteo
  participant W as WMS
  S->>A: planificar ubicación/SKU
  A->>W: solicitar versión de StockPosition
  W-->>A: esperado y versión
  A->>A: contar offline y adjuntar evidencia
  A->>W: enviar observado + versión + idempotency key
  alt sin conflicto
    W-->>A: CountPosted / ajuste autorizado
  else diferencia o versión vieja
    W-->>A: Recount/Exception
    S->>A: decidir con causa
    A->>W: aplicar resolución
  end
```

- **Reglas nuevas:** alcance del plan, conteo ciego, tolerancia, doble conteo, cuarentena y momento de congelar movimientos; son D/C según política.
- **Datos compartidos:** `LocationRef`, `StockSnapshot`, `CycleCountObservation`, `InventoryMovementFact`; stock físico solo WMS.
- **Offline:** sí para observación, fotos y evidencia; no afirmar saldo final hasta resolver versión/conflicto.
- **Conflictos:** movimiento concurrente, SKU/lote no identificado, ubicación bloqueada, ajuste fuera de tolerancia, duplicado de envío.

## Microapp C — Gestor de pedidos OMS + WMS + CRM

### Alcance

Funciones OMS-001..008; consume CRM-001/002/008 para identidad/consentimiento, WMS-005/007/008 para disponibilidad/preparación y ERP-003/005 como capacidades financieras externas.

```mermaid
sequenceDiagram
  participant U as Canal/agente
  participant O as Microapp Gestor de pedidos
  participant C as CRM
  participant W as WMS
  participant E as ERP
  U->>O: capturar pedido
  O->>C: validar referencia/consentimiento
  C-->>O: snapshot versionado
  O->>E: validar pago/crédito según política
  E-->>O: resultado pendiente/confirmado
  O->>W: solicitar disponibilidad/reserva
  W-->>O: disponibilidad y reservation ref
  O->>W: liberar demanda de preparación
  W-->>O: pick/pack o excepción
  O->>O: coordinar envío/devolución
```

- **Reglas nuevas:** política de promesa, cancelación por línea, prioridad de sourcing, sustitución, hold y compensación; no se copian desde otro sistema sin decisión.
- **Datos compartidos:** `CustomerReference`, `OrderDemand`, `AvailabilityResult`, `PaymentResult`, `ShipmentFact`, `FinancialDocumentReference`.
- **Offline:** captura/edición local condicionada; validación, reserva, pago y release requieren sincronización. El cliente debe ver `PENDING`, no falso confirmado.
- **Conflictos:** precio o consentimiento cambió, pago rechazado, stock reservado por otro pedido, WMS caído, cancelación durante picking, entrega tardía, devolución parcial.

## Por qué no es un dominio gigante

1. La microapp coordina casos de uso; no posee `StockPosition`, `CashSession` ni `CustomerProfile`.
2. Cada lado expone un contrato mínimo y hechos confirmados; los snapshots permiten autonomía sin convertir copias en autoridad.
3. Las fallas son estados explícitos y reintentables, no excepciones ocultas en una transacción única.
4. La composición se puede probar con contratos y escenarios de conflicto antes de elegir monolito modular o servicios separados.
