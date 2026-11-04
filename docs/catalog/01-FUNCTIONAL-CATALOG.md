# HOLAMIGO CORE — Fase 3 — Catálogo funcional empresarial

## Propósito y convención

Este catálogo convierte la investigación de `docs/research/` y `docs/patterns/` en funciones trazables. Una función es una capacidad/caso de uso empresarial observable; no es una pantalla, endpoint ni tabla.

**Evidencia:** `[F]` = respaldada por los documentos de investigación; `[H]` = hipótesis de diseño que debe validarse con procesos reales. **Reutilización:** A = infraestructura universal; B = capacidad empresarial reutilizable; C = regla de dominio; D = configuración empresarial; E = integración externa. **Offline:** `Sí` solo si la operación puede registrarse localmente sin afirmar un hecho que depende del servidor; `Cond.` requiere idempotencia, cola y resolución de conflictos.

## Jerarquía funcional

```mermaid
flowchart TD
  ERP[ERP] --> ERPFIN[Finanzas operativas]
  ERP --> ERPBUY[Compras]
  WMS[WMS] --> WMSINV[Inventario y ubicaciones]
  WMS --> WMSFUL[Recepción y preparación]
  OMS[OMS] --> OMSORD[Pedido y promesa]
  OMS --> OMSRET[Entrega y devolución]
  CRM[CRM] --> CRMREL[Cliente y contacto]
  CRM --> CRMPIPE[Oportunidades y actividades]
  ERPFIN -->|hecho financiero confirmado| OMSORD
  OMSORD -->|demanda y líneas| WMSFUL
  CRMREL -->|referencia/snapshot autorizado| OMSORD
  WMSINV -->|disponibilidad confirmada| OMSORD
```

## Índice de funciones

| ID | Nombre | Sistema | Dominio responsable | Propietario | Clase | Evidencia |
|---|---|---|---|---|---|---|
| ERP-001 | Abrir y cerrar caja | ERP | Caja | Caja | B/C | [F] |
| ERP-002 | Registrar movimiento de caja | ERP | Caja | Caja | B/C | [F] |
| ERP-003 | Registrar pago | ERP | Cuentas por cobrar/pagar | Tesorería | B/C/E | [F] |
| ERP-004 | Conciliar caja/banco | ERP | Tesorería | Conciliación | B/C/D | [F] |
| ERP-005 | Emitir documento financiero | ERP | Contabilidad operativa | Finanzas | B/C/D/E | [F] |
| ERP-006 | Crear solicitud/orden de compra | ERP | Compras | Compras | B/C/D | [F] |
| ERP-007 | Recibir y cotejar compra | ERP | Compras | Recepción/Finanzas | B/C/D | [F] |
| ERP-008 | Revertir o ajustar operación | ERP | Control financiero | Finanzas | B/C | [F/H] |
| WMS-001 | Definir ubicación y capacidad | WMS | Inventario | Inventario | B/C/D | [F] |
| WMS-002 | Registrar recepción física | WMS | Recepción | Recepción | B/C | [F] |
| WMS-003 | Ejecutar putaway | WMS | Almacenamiento | Almacén | B/C/D | [F] |
| WMS-004 | Registrar movimiento de inventario | WMS | Inventario | Inventario | B/C/C | [F] |
| WMS-005 | Reservar/asignar stock | WMS | Disponibilidad | Inventario/OMS | B/C | [F] |
| WMS-006 | Registrar conteo cíclico | WMS | Control de inventario | Control | B/C/D | [F] |
| WMS-007 | Ejecutar picking y packing | WMS | Preparación | Operación | B/C/D | [F] |
| WMS-008 | Liberar excepción de almacén | WMS | Excepciones | Supervisor | B/C/D | [F/H] |
| OMS-001 | Capturar pedido | OMS | Orden | Servicio comercial | B/C/E | [F] |
| OMS-002 | Validar pedido | OMS | Orden | OMS | B/C/D | [F] |
| OMS-003 | Prometer y asignar cumplimiento | OMS | Orquestación | OMS | B/C/D/E | [F] |
| OMS-004 | Liberar pedido a preparación | OMS | Fulfillment | OMS/WMS | B/C | [F] |
| OMS-005 | Coordinar entrega | OMS | Distribución | OMS/Logística | B/C/E | [F] |
| OMS-006 | Registrar devolución | OMS | Devoluciones | Servicio/OMS | B/C/D/E | [F] |
| OMS-007 | Resolver excepción de pedido | OMS | Excepciones | Supervisor | B/C/D | [F/H] |
| OMS-008 | Cancelar o modificar pedido | OMS | Orden | OMS | B/C/D | [F] |
| CRM-001 | Registrar cliente comercial | CRM | Identidad comercial | CRM | B/C/D | [F] |
| CRM-002 | Registrar contacto y relación | CRM | Relaciones | CRM | B/C/D | [F] |
| CRM-003 | Capturar lead | CRM | Prospección | Comercial | B/C/D/E | [F] |
| CRM-004 | Calificar oportunidad | CRM | Pipeline | Comercial | B/C/D | [F] |
| CRM-005 | Gestionar actividad y seguimiento | CRM | Actividades | Comercial | B/C/D | [F] |
| CRM-006 | Convertir oportunidad | CRM | Pipeline | Comercial | B/C/D/E | [F/H] |
| CRM-007 | Consultar historial comercial | CRM | Historial | CRM | B/C | [F] |
| CRM-008 | Gestionar consentimiento y preferencias | CRM | Privacidad/relación | CRM | B/C/D/E | [F/H] |

## ERP — Finanzas operativas y compras

Jerarquía: **ERP → Caja/Tesorería/Compras → operación diaria → caso de uso → regla**.

### ERP-001 — Abrir y cerrar caja

- **Sistema/dominio/proceso:** ERP / Caja / turno de caja.
- **Actor:** cajero abre; supervisor valida cierre. **Pre:** usuario, caja y período habilitados; no existe turno abierto incompatible.
- **Entradas/salidas:** fondo inicial, terminal, fecha → `CashSession` abierta/cerrada, saldo esperado y diferencia.
- **Reglas/validaciones:** una sesión activa por caja/turno según configuración; cierre exige recuento y no borra movimientos; diferencia requiere explicación o autorización. Estados `OPEN → COUNTED → CLOSED` y evento `CashSessionClosed`.
- **Excepciones/permisos:** caja ocupada, período cerrado, diferencia fuera de tolerancia; abrir/cerrar separado de aprobar diferencia. Permisos por rol de caja/supervisor.
- **Datos/relaciones/auditoría:** caja, usuario, moneda, fondo, movimientos, conteo, tolerancia; relaciona ERP-002/004. Auditar actor, timestamps, motivo y valores antes/después.
- **Offline/clase/evidencia:** `Cond.`: puede capturarse apertura/conteo local con ID idempotente, pero el cierre autoritativo es online; B/C/D; [F] `01-ERP §4, §8`; [F] `02-COMMON-PATTERNS` ciclo de vida/auditoría.

### ERP-002 — Registrar movimiento de caja

- **Sistema/dominio/proceso:** ERP / Caja / entradas, salidas y ajustes.
- **Actor:** cajero; **pre:** sesión abierta, moneda y motivo válidos.
- **Entradas/salidas:** tipo, importe, medio, referencia y concepto → `CashMovement` con saldo proyectado.
- **Reglas/validaciones:** importe positivo con tipo explícito; no mezclar movimiento de caja con movimiento de inventario; medio y cuenta deben ser compatibles. Estados `DRAFT → POSTED → REVERSED`; evento `CashMovementPosted`.
- **Excepciones/permisos:** saldo insuficiente según política, duplicado, moneda incompatible, sesión cerrada; reversión no edición destructiva. Permiso para registrar vs ajustar.
- **Datos/relaciones/auditoría:** sesión, importe, moneda, motivo, usuario, referencia externa; ERP-001/003/008. Auditar evidencia y dispositivo.
- **Offline/clase/evidencia:** `Sí/Cond.` para captura, no para confirmar conciliación; B/C; [F] `01-ERP §4`; [F] `03-DOMAIN-SPECIFIC-RULES` movimiento de caja ≠ inventario.

### ERP-003 — Registrar pago

- **Sistema/dominio/proceso:** ERP / Tesorería / aplicación de pagos.
- **Actor:** cajero/tesorería; **pre:** tercero, moneda, medio y documento aplicable identificados.
- **Entradas/salidas:** importe, medio, referencia, documento(s), fecha valor → `Payment` aplicado o pendiente.
- **Reglas/validaciones:** no superar saldo aplicable sin sobrepago permitido; separar autorización del asiento; una referencia externa no se procesa dos veces. Estados `INITIATED → AUTHORIZED → POSTED → VOIDED`; evento `PaymentPosted`.
- **Excepciones/permisos:** rechazo de proveedor de pago, pago parcial, diferencia de cambio, retención o período cerrado; permisos por monto y medio.
- **Datos/relaciones/auditoría:** tercero contable, documento, cuenta, moneda, método, autorización; ERP-002/004/005 y OMS-002 solo por contrato. Auditar respuesta externa y correlación.
- **Offline/clase/evidencia:** `Cond.`: se puede encolar intención, no afirmar autorización; B/C/E; [F] `01-ERP §5–§6`, `06-SOURCES`.

### ERP-004 — Conciliar caja/banco

- **Sistema/dominio/proceso:** ERP / Tesorería / conciliación.
- **Actor:** tesorero; **pre:** período y extracto disponibles, movimientos posteados.
- **Entradas/salidas:** extracto, líneas internas, reglas de match → coincidencias, diferencias y partidas pendientes.
- **Reglas/validaciones:** matching por referencia/importe/fecha según configuración; la conciliación no modifica el hecho externo; diferencias requieren ajuste/reversión trazable. Estados `OPEN → MATCHED/PARTIAL → RECONCILED → EXCEPTION`.
- **Excepciones/permisos:** duplicado, comisión, fecha valor distinta, movimiento no identificado; aprobar ajustes separado. Datos: cuenta, extracto, línea, tolerancia, evidencia.
- **Relaciones/auditoría/offline:** ERP-002/003/008; auditar regla y resultado del match. Offline solo preparación local; B/C/D/E; [F] `01-ERP §6`, `02-COMMON-PATTERNS` conciliación.

### ERP-005 — Emitir documento financiero

- **Sistema/dominio/proceso:** ERP / Contabilidad operativa / factura, nota, comprobante.
- **Actor:** facturación/contabilidad; **pre:** tercero, líneas, impuestos y período válidos.
- **Entradas/salidas:** líneas, cantidades, precios, impuestos, cuentas → documento numerado y asiento o estado pendiente.
- **Reglas/validaciones:** numeración, período, totales, moneda e impuestos; pedido no es factura; emisión legal puede requerir integración externa. Estados `DRAFT → ISSUED → POSTED → CREDITED/VOIDED`.
- **Excepciones/permisos:** consecutivo agotado, validación fiscal fallida, período cerrado, nota parcial; permisos de emitir/anular separados.
- **Datos/relaciones/auditoría/offline:** ERP-003/006/007 y OMS-005 por referencia; auditar snapshot de líneas y autoridad. Offline solo borrador; B/C/D/E; [F] `01-ERP §5`, `03-DOMAIN-SPECIFIC-RULES` pedido ≠ factura.

### ERP-006 — Crear solicitud/orden de compra

- **Sistema/dominio/proceso:** ERP / Compras / abastecimiento.
- **Actor:** solicitante/compras; **pre:** proveedor, artículos, presupuesto y política configurados.
- **Entradas/salidas:** necesidad, cantidades, precio/condiciones → solicitud u orden con versión y aprobación.
- **Reglas/validaciones:** proveedor habilitado, presupuesto, segregación de funciones, tolerancias y aprobaciones; orden compromete intención, no recepción ni pago. Estados `DRAFT → APPROVAL → APPROVED → SENT → CLOSED/CANCELLED`.
- **Excepciones/permisos:** proveedor bloqueado, presupuesto insuficiente, cambio después de aprobar; re-aprobación según impacto.
- **Datos/relaciones/auditoría/offline:** proveedor, líneas, centro de costo, términos, aprobadores; ERP-007/005. Auditar versiones y decisiones; Cond.; B/C/D; [F] `01-ERP §7`, `02-COMMON-PATTERNS` aprobación.

### ERP-007 — Recibir y cotejar compra

- **Sistema/dominio/proceso:** ERP / Compras / recepción y matching.
- **Actor:** recepción/contabilidad; **pre:** orden y documento del proveedor identificables.
- **Entradas/salidas:** orden, recepción física, factura → recepción, match 2/3 vías, discrepancia o obligación.
- **Reglas/validaciones:** comparar orden–recepción–factura según política; tolerancias configurables; recepción física no equivale a factura ni pago. Estados `RECEIVED → MATCHED/PARTIAL → BLOCKED/ACCEPTED`.
- **Excepciones/permisos:** faltante, exceso, precio distinto, duplicado, factura sin recepción; liberar bloqueo requiere rol autorizado.
- **Datos/relaciones/auditoría/offline:** ERP-006/005, WMS-002 por contrato; auditar evidencia de cada documento. Cond.; B/C/D/E; [F] `01-ERP §7`, `02-WMS §6`.

### ERP-008 — Revertir o ajustar operación

- **Sistema/dominio/proceso:** ERP / Control financiero / compensación.
- **Actor:** supervisor/finanzas; **pre:** operación posteada, motivo y período habilitados.
- **Entradas/salidas:** operación original, motivo, autorización → reversión/ajuste enlazado.
- **Reglas/validaciones:** no editar hecho posteado; reversión conserva referencia, importe/moneda y actor; ajuste puede requerir período nuevo. Estado `POSTED → REVERSED/ADJUSTED` y evento `OperationReversed`.
- **Excepciones/permisos:** período cerrado, documento fiscal ya reportado, dependencia conciliada; doble aprobación según riesgo.
- **Datos/relaciones/auditoría/offline:** cualquier ERP-001..007; bitácora inmutable y motivo obligatorio. No offline para autoridad; B/C; [F] `02-COMMON-PATTERNS` reversiones.

## WMS — Inventario y preparación

### WMS-001 — Definir ubicación y capacidad

- **Sistema/dominio/proceso:** WMS / Inventario / maestro de almacén.
- **Actor:** administrador de almacén; **pre:** almacén y unidades de medida definidos.
- **Entradas/salidas:** almacén, zona, ubicación, capacidad y restricciones → `Location` habilitada.
- **Reglas/validaciones:** código único dentro del almacén; capacidad, temperatura, producto permitido y estado de ubicación verificables. `DRAFT → ACTIVE → BLOCKED/RETIRED`.
- **Excepciones/permisos:** ubicación ocupada, incompatibilidad, capacidad superada; permisos de maestro restringidos.
- **Datos/relaciones/auditoría/offline:** almacén, zona, capacidad, restricciones; WMS-002/003/004. Auditar cambios de capacidad; B/C/D; [F] `02-WMS §3–§5`.

### WMS-002 — Registrar recepción física

- **Sistema/dominio/proceso:** WMS / Recepción / inbound.
- **Actor:** recepcionista; **pre:** cita/orden/referencia disponible o excepción autorizada.
- **Entradas/salidas:** documento de origen, SKU, lote/serie, cantidad, condición → `Receipt` y stock en estado recibido.
- **Reglas/validaciones:** unidad, lote/serie, cantidad y condición; no liberar a disponible sin política de calidad/putaway. `EXPECTED → RECEIVING → RECEIVED → EXCEPTION`.
- **Excepciones/permisos:** exceso, faltante, daño, SKU desconocido, duplicado; supervisor decide cuarentena/aceptación.
- **Datos/relaciones/auditoría/offline:** orden ERP/OMS, producto, ubicación temporal; WMS-003/004 y ERP-007. Captura offline condicionada por reserva de IDs; B/C/D; [F] `02-WMS §6–§7`.

### WMS-003 — Ejecutar putaway

- **Sistema/dominio/proceso:** WMS / Almacenamiento / ubicación dirigida.
- **Actor:** operario; **pre:** recepción confirmada y ubicación elegible.
- **Entradas/salidas:** unidad logística, ubicación origen/destino, cantidad → tarea y confirmación de ubicación.
- **Reglas/validaciones:** no exceder capacidad ni romper restricciones FIFO/FEFO/compatibilidad; intención de tarea ≠ movimiento confirmado. `CREATED → ASSIGNED → IN_PROGRESS → CONFIRMED/EXCEPTION`.
- **Excepciones/permisos:** ubicación llena, daño, diferencia de conteo, dispositivo sin conexión; supervisor reasigna.
- **Datos/relaciones/auditoría/offline:** WMS-001/002/004; operador, timestamp, origen/destino, motivo; Cond.; B/C/D; [F] `02-WMS §7`, `03-DOMAIN-SPECIFIC-RULES`.

### WMS-004 — Registrar movimiento de inventario

- **Sistema/dominio/proceso:** WMS / Inventario / transferencia, ajuste o consumo.
- **Actor:** operario/supervisor; **pre:** SKU, cantidad, unidad y ubicaciones válidos.
- **Entradas/salidas:** origen, destino, cantidad, lote/serie, motivo → `InventoryMovement` y saldos por ubicación.
- **Reglas/validaciones:** no saldo negativo salvo política explícita; origen/destino y motivo tipados; cada hecho tiene correlación e idempotencia. `PROPOSED → CONFIRMED → REVERSED`.
- **Excepciones/permisos:** diferencia, ubicación bloqueada, lote incompatible, duplicado; ajuste requiere autorización.
- **Datos/relaciones/auditoría/offline:** producto, ubicación, cantidad, UOM, lote/serie, actor; WMS-003/005/006/007. Auditar antes/después; Cond. con conflicto; B/C; [F] `02-WMS §8`, `03-DOMAIN-SPECIFIC-RULES`.

### WMS-005 — Reservar/asignar stock

- **Sistema/dominio/proceso:** WMS / Disponibilidad / reserva para demanda.
- **Actor:** OMS/WMS; **pre:** demanda válida, política y stock elegible.
- **Entradas/salidas:** referencia de demanda, SKU, cantidad, prioridad, restricciones → `Reservation` o rechazo.
- **Reglas/validaciones:** reserva no es movimiento físico; no sobre-reservar disponibilidad comprometible; liberar/reasignar según ciclo. `REQUESTED → RESERVED → RELEASED/CONSUMED/EXPIRED`.
- **Excepciones/permisos:** stock insuficiente, conflicto de reserva, lote no elegible; reglas de prioridad configurables.
- **Datos/relaciones/auditoría/offline:** WMS-004/007, OMS-003/004; auditar demanda y decisión. Online autoritativo; B/C/E; [F] `02-WMS §9`, `03-REUSE-MATRIX`.

### WMS-006 — Registrar conteo cíclico

- **Sistema/dominio/proceso:** WMS / Control / cycle count.
- **Actor:** contador; **pre:** ubicación/alcance y ventana autorizados.
- **Entradas/salidas:** ubicación, SKU, cantidad observada, lote/serie → conteo, diferencia y ajuste aprobado.
- **Reglas/validaciones:** separar cantidad esperada de observada; conteo ciego según política; diferencia no ajusta automáticamente si requiere aprobación. `PLANNED → COUNTING → REVIEW → POSTED/RECOUNT`.
- **Excepciones/permisos:** ubicación en movimiento, SKU no identificado, tolerancia excedida; supervisor aprueba ajuste/reconteo.
- **Datos/relaciones/auditoría/offline:** WMS-004/008; plan, evidencia, operador, dispositivo, timestamp. Offline sí para captura con versión; B/C/D; [F] `02-WMS §10`, `01-STANDARDS` auditoría.

### WMS-007 — Ejecutar picking y packing

- **Sistema/dominio/proceso:** WMS / Preparación / fulfillment.
- **Actor:** picker/packer; **pre:** ola/tarea liberada, reserva y ubicación elegibles.
- **Entradas/salidas:** demanda, líneas, estrategia, empaque → `PickTask`, `Pack` y unidades despachables.
- **Reglas/validaciones:** no pickear más que asignado; respetar lote/serie/FEFO cuando aplique; packing confirma contenido, no entrega. `RELEASED → PICKING → PICKED → PACKED → SHORT/EXCEPTION`.
- **Excepciones/permisos:** faltante, daño, sustitución, empaque incompatible; sustitución requiere regla/autoridad.
- **Datos/relaciones/auditoría/offline:** OMS-004/005, WMS-005/008; líneas, UOM, unidad logística, peso/volumen; Cond.; B/C/D; [F] `02-WMS §11`, `03-OMS §7`.

### WMS-008 — Liberar excepción de almacén

- **Sistema/dominio/proceso:** WMS / Excepciones / resolución operativa.
- **Actor:** supervisor; **pre:** excepción abierta con evidencia.
- **Entradas/salidas:** tipo, evidencia, decisión → reintento, sustitución, cuarentena, ajuste o escalamiento.
- **Reglas/validaciones:** excepción no se oculta cambiando estado; resolución explícita, autoridad y causa. `OPEN → INVESTIGATING → RESOLVED/ESCALATED/REJECTED`.
- **Excepciones/permisos:** sin evidencia, autoridad insuficiente, conflicto con reserva/entrega; permisos por clase de excepción.
- **Datos/relaciones/auditoría/offline:** relaciona WMS-002..007 y OMS-007; auditoría obligatoria; Cond. solo captura. B/C/D; [F/H] `02-WMS §12`, `02-COMMON-PATTERNS` excepciones.

## OMS — Pedidos, entrega y devoluciones

### OMS-001 — Capturar pedido

- **Sistema/dominio/proceso:** OMS / Orden / captura.
- **Actor:** cliente/canal/agente; **pre:** canal, comprador, líneas y política de precios identificables.
- **Entradas/salidas:** cliente referenciado, líneas, dirección, canal, condiciones → `Order` versionado en borrador/recibido.
- **Reglas/validaciones:** pedido es intención comercial; no es factura ni reserva física; idempotencia por clave de canal. `DRAFT → RECEIVED → VALIDATING`.
- **Excepciones/permisos:** cliente no identificado, precio vencido, SKU inválido, duplicado; canal no puede aprobar excepciones de backoffice.
- **Datos/relaciones/auditoría/offline:** CRM-001/002 por referencia/snapshot; OMS-002; auditoría de payload original. Sí para captura local, confirmación Cond.; B/E; [F] `03-OMS §6`, `03-DOMAIN-SPECIFIC-RULES`.

### OMS-002 — Validar pedido

- **Sistema/dominio/proceso:** OMS / Orden / validación.
- **Actor:** OMS/reglas de negocio; **pre:** pedido recibido.
- **Entradas/salidas:** pedido, cliente, precios, impuestos, disponibilidad y riesgo → válido, rechazado o pendiente.
- **Reglas/validaciones:** líneas, dirección, precio, crédito/pago, disponibilidad y políticas; cada validación debe declarar fuente y versión. `VALIDATING → VALIDATED/REJECTED/ON_HOLD`.
- **Excepciones/permisos:** precio cambió, pago rechazado, dirección inválida, crédito excedido; override separado y auditado.
- **Datos/relaciones/auditoría/offline:** ERP-003/005, WMS-005, CRM-001; registrar resultado y motivo. Online para autoridad; B/C/E; [F] `03-OMS §7–§8`.

### OMS-003 — Prometer y asignar cumplimiento

- **Sistema/dominio/proceso:** OMS / Orquestación / ATP y sourcing.
- **Actor:** OMS/planificador; **pre:** pedido validado y fuentes de inventario/tiempo disponibles.
- **Entradas/salidas:** demanda, ubicaciones, fechas, prioridades → promesa por línea y asignación/rechazo.
- **Reglas/validaciones:** disponibilidad no equivale a reserva ni entrega; promesa debe registrar fecha, fuente y política. `REQUESTED → PROMISED → ALLOCATED/PARTIAL/UNAVAILABLE`.
- **Excepciones/permisos:** stock cambiante, fuente caída, promesa imposible; replanificación no debe borrar promesa histórica.
- **Datos/relaciones/auditoría/offline:** WMS-005, OMS-004, ERP-006; auditar cálculo/snapshot. Cond.; B/C/E; [F] `03-OMS §9`, `02-COMMON-PATTERNS` reservas.

### OMS-004 — Liberar pedido a preparación

- **Sistema/dominio/proceso:** OMS / Fulfillment / release.
- **Actor:** OMS/operaciones; **pre:** validado, promesa/allocación y condiciones de pago según política.
- **Entradas/salidas:** pedido, líneas elegibles, instrucciones → demanda WMS y estado liberado.
- **Reglas/validaciones:** liberar solo líneas elegibles; no acoplar transacción distribuida con WMS; contrato idempotente y correlación. `READY → RELEASED → ACK/REJECTED`.
- **Excepciones/permisos:** WMS no disponible, stock cambiado, línea bloqueada; retry seguro y escalamiento.
- **Datos/relaciones/auditoría/offline:** OMS-003, WMS-007; evento `OrderReleased`; auditar versión enviada. Online/cola; B/E; [F] `03-OMS §10`, `05-ARCHITECTURAL-IMPLICATIONS`.

### OMS-005 — Coordinar entrega

- **Sistema/dominio/proceso:** OMS / Distribución / despacho y entrega.
- **Actor:** coordinador/carrier; **pre:** packing/dispatch y dirección válidos.
- **Entradas/salidas:** paquete, dirección, transportista, servicio → envío, tracking, prueba de entrega o excepción.
- **Reglas/validaciones:** despacho no equivale a entrega; conservar eventos del transportista; fechas y estados son por envío/línea. `READY → DISPATCHED → IN_TRANSIT → DELIVERED/FAILED/RETURNED`.
- **Excepciones/permisos:** dirección, carrier, intento fallido, pérdida/daño; reintento/cancelación con política.
- **Datos/relaciones/auditoría/offline:** WMS-007, ERP-005/003, OMS-006; audit tracking y evidencia; B/E; [F] `03-OMS §11–§12`.

### OMS-006 — Registrar devolución

- **Sistema/dominio/proceso:** OMS / Devoluciones / RMA.
- **Actor:** servicio/operación; **pre:** pedido/entrega identificable y política aplicable.
- **Entradas/salidas:** motivo, líneas, condición, transporte, resolución → autorización y recepción de retorno.
- **Reglas/validaciones:** devolución física, nota crédito y reemplazo son hechos relacionados pero distintos; validar ventana, cantidad y motivo. `REQUESTED → AUTHORIZED → IN_TRANSIT → RECEIVED → INSPECTED → RESOLVED`.
- **Excepciones/permisos:** sin pedido, fuera de ventana, daño, parcial, fraude; aprobación por motivo/importe.
- **Datos/relaciones/auditoría/offline:** OMS-005, WMS-002/008, ERP-005/008; auditar decisión y condición; Cond.; B/C/D/E; [F] `03-OMS §13`, `03-DOMAIN-SPECIFIC-RULES`.

### OMS-007 — Resolver excepción de pedido

- **Sistema/dominio/proceso:** OMS / Excepciones / coordinación.
- **Actor:** supervisor; **pre:** excepción con causa y contexto.
- **Entradas/salidas:** error, eventos, política, decisión → reintento, hold, sustitución, cancelación o escalamiento.
- **Reglas/validaciones:** separar estado de la orden de estado de pago, preparación, envío y devolución; resolución idempotente. `OPEN → TRIAGED → RESOLVED/ESCALATED`.
- **Excepciones/permisos:** conflicto de versiones, dependencia caída, falta de autoridad; auditoría de override.
- **Datos/relaciones/auditoría/offline:** OMS-002..006 y CRM/ERP/WMS; B/C/D/E; [F/H] `03-OMS §14`, `02-COMMON-PATTERNS`.

### OMS-008 — Cancelar o modificar pedido

- **Sistema/dominio/proceso:** OMS / Orden / cambio de ciclo de vida.
- **Actor:** cliente/agente/supervisor; **pre:** política y estado por línea permiten cambio.
- **Entradas/salidas:** orden, líneas, motivo, versión → orden versionada, cancelación parcial o rechazo.
- **Reglas/validaciones:** no cancelar lo ya entregado sin devolución; liberar reserva y notificar dependencias; concurrencia optimista. `RECEIVED/ALLOCATED → CANCEL_REQUESTED → CANCELLED/PARTIAL/REJECTED`.
- **Excepciones/permisos:** picking iniciado, pago autorizado, factura emitida, carrier despachado; autorización por etapa.
- **Datos/relaciones/auditoría/offline:** OMS-003/004/005/006, WMS-005, ERP-003/005; audit versión/motivo; Cond.; B/C/D; [F] `03-OMS §8, §12`.

## CRM — Relación comercial

### CRM-001 — Registrar cliente comercial

- **Sistema/dominio/proceso:** CRM / Identidad comercial / cuenta o persona.
- **Actor:** comercial/servicio; **pre:** fuente y reglas de duplicidad disponibles.
- **Entradas/salidas:** identidad, segmento, canales, consentimiento → `CustomerProfile` CRM.
- **Reglas/validaciones:** cliente CRM no es automáticamente tercero contable; deduplicar con criterio configurable; conservar origen. `PROSPECT/ACTIVE → BLOCKED/INACTIVE`.
- **Excepciones/permisos:** duplicado, identidad incompleta, consentimiento faltante; merge requiere autorización y trazabilidad.
- **Datos/relaciones/auditoría/offline:** identificadores, nombre, canales, consentimientos; CRM-002/003/OMS-001 por contrato. Auditoría de merge; Cond.; B/C/D; [F] `04-CRM §6`, `03-DOMAIN-SPECIFIC-RULES`.

### CRM-002 — Registrar contacto y relación

- **Sistema/dominio/proceso:** CRM / Relaciones / contacto, rol y cuenta.
- **Actor:** comercial; **pre:** cliente/persona identificable.
- **Entradas/salidas:** persona, cargo, canales, relación y vigencia → `Contact` y relación versionada.
- **Reglas/validaciones:** una persona puede tener relaciones contextuales; no asumir una sola cardinalidad; privacidad por propósito. `DRAFT → ACTIVE → INACTIVE`.
- **Excepciones/permisos:** contacto duplicado, relación vencida, canal no consentido; permisos por campo sensible.
- **Datos/relaciones/auditoría/offline:** CRM-001/005/008; auditar cambios de relación; Sí para captura, sincronización Cond.; B/C/D; [F] `04-CRM §7`.

### CRM-003 — Capturar lead

- **Sistema/dominio/proceso:** CRM / Prospección / lead intake.
- **Actor:** marketing/comercial/canal; **pre:** fuente, consentimiento y mínimo de contacto.
- **Entradas/salidas:** fuente, persona/cuenta, interés, fecha → `Lead` asignado o pendiente.
- **Reglas/validaciones:** origen y consentimiento trazables; no convertir automáticamente si falta identidad; deduplicación configurable. `NEW → ASSIGNED → QUALIFYING → CONVERTED/DISQUALIFIED/NURTURE`.
- **Excepciones/permisos:** spam, fuente no confiable, opt-out, duplicado; razones de descarte normalizadas.
- **Datos/relaciones/auditoría/offline:** CRM-001/002/004; auditoría de fuente y assignment; Sí/Cond.; B/C/D/E; [F] `04-CRM §8`.

### CRM-004 — Calificar oportunidad

- **Sistema/dominio/proceso:** CRM / Pipeline / opportunity qualification.
- **Actor:** vendedor; **pre:** lead/contacto y etapa configuradas.
- **Entradas/salidas:** necesidad, valor estimado, probabilidad, competencia, próxima acción → `Opportunity` en pipeline.
- **Reglas/validaciones:** etapas y probabilidades son configuración, no estándar; separar estimación de pedido confirmado. `OPEN → QUALIFIED → PROPOSAL → WON/LOST/ON_HOLD`.
- **Excepciones/permisos:** datos incompletos, oportunidad duplicada, pérdida sin motivo; override auditado.
- **Datos/relaciones/auditoría/offline:** CRM-003/005/006; auditar etapa, actor y fecha; Sí para notas, autoridad Cond.; B/C/D; [F] `04-CRM §9–§10`.

### CRM-005 — Gestionar actividad y seguimiento

- **Sistema/dominio/proceso:** CRM / Actividades / tarea, llamada, reunión, próximo contacto.
- **Actor:** comercial; **pre:** sujeto y responsable identificados.
- **Entradas/salidas:** tipo, responsable, fecha, resultado, próxima acción → actividad e historial.
- **Reglas/validaciones:** actividad debe tener sujeto, responsable y resultado/estado; no confundir evento de negocio con nota libre. `PLANNED → IN_PROGRESS → DONE/CANCELLED/OVERDUE`.
- **Excepciones/permisos:** reasignación, actividad vencida, conflicto de agenda; privacidad por rol.
- **Datos/relaciones/auditoría/offline:** CRM-001..004/007; audit timestamps y cambios; Sí con sincronización; A/B/C según capacidad; [F] `04-CRM §11`.

### CRM-006 — Convertir oportunidad

- **Sistema/dominio/proceso:** CRM / Pipeline / conversión comercial.
- **Actor:** vendedor/supervisor; **pre:** oportunidad calificada y reglas de conversión.
- **Entradas/salidas:** oportunidad, cliente/contacto, propuesta → cliente/pedido potencial o cuenta referenciada.
- **Reglas/validaciones:** conversión no crea automáticamente factura; mapping y ownership explícitos; idempotencia. `QUALIFIED → CONVERTING → WON/CONVERTED/REJECTED`.
- **Excepciones/permisos:** cliente duplicado, crédito requerido, producto sin maestro, contrato externo; aprobación por valor.
- **Datos/relaciones/auditoría/offline:** CRM-001/004, OMS-001, ERP-006 por contrato; auditar mapping; Cond.; B/C/E; [F/H] `04-CRM §12`, `03-DOMAIN-SPECIFIC-RULES`.

### CRM-007 — Consultar historial comercial

- **Sistema/dominio/proceso:** CRM / Historial / vista de hechos y actividades.
- **Actor:** comercial/servicio; **pre:** autorización de acceso.
- **Entradas/salidas:** identificador/contexto → read model de actividades, oportunidades, pedidos referenciados y consentimientos.
- **Reglas/validaciones:** mostrar hechos con fuente y fecha; no presentar snapshot como autoridad financiera; filtrar por propósito/rol. Estado de consulta no muta negocio.
- **Excepciones/permisos:** dato no sincronizado, conflicto, acceso restringido; marcar frescura y origen.
- **Datos/relaciones/auditoría/offline:** CRM-001..006 y referencias OMS/ERP; auditar acceso a datos sensibles; Sí si snapshot local; A/B/E; [F] `04-CRM §13`, `05-ARCHITECTURAL-IMPLICATIONS`.

### CRM-008 — Gestionar consentimiento y preferencias

- **Sistema/dominio/proceso:** CRM / Privacidad / consentimiento y canales.
- **Actor:** cliente/agente autorizado; **pre:** sujeto y propósito identificados.
- **Entradas/salidas:** propósito, canal, evidencia, vigencia → preferencia/consentimiento versionado.
- **Reglas/validaciones:** propósito, fecha, fuente y revocación; no enviar comunicación si preferencia vigente lo prohíbe. `REQUESTED → GRANTED/REFUSED → REVOKED/EXPIRED`.
- **Excepciones/permisos:** evidencia insuficiente, conflicto de fuentes, revocación retroactiva; acceso restringido.
- **Datos/relaciones/auditoría/offline:** cliente/contacto/actividad; audit trail y retención; captura offline Cond. hasta reconciliar; B/C/D/E; [F/H] `04-CRM §14`, `06-RESEARCH-GAPS`.

## Trazabilidad y límites

- Las referencias locales son trazabilidad de investigación, no sustituyen validación con usuarios, jurisdicción colombiana, políticas de la empresa ni contratos externos.
- ERP conserva autoridad sobre hechos financieros; WMS sobre hechos físicos de inventario; OMS sobre coordinación de la orden; CRM sobre relación comercial. Las integraciones intercambian referencias, snapshots y hechos confirmados, no agregados universales.
- Cualquier función marcada `[H]` debe convertirse en pregunta/escenario de `08-OPEN-QUESTIONS.md` antes de diseñar el núcleo.
