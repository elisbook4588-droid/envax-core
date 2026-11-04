# HOLAMIGO CORE · Fase 1 · 03 — OMS

**Foco:** ingreso, validación, promesa/gestión de pedidos, ejecución, entregas, devoluciones y excepciones. **Corte:** 2026-11-03.  
**Convención:** **[D]** documentado; **[A]** abstracción analítica; **[P]** pendiente. Fuentes completas en [06-SOURCES.md](06-SOURCES.md).

## Síntesis ejecutiva

El OMS controla el **compromiso comercial de cumplir una demanda** y su seguimiento a través de áreas o sistemas que ejecutan el trabajo. Oracle Order Management diferencia expresamente el estado de **pedido, línea, tarea de cumplimiento y proceso de orquestación**; ERPNext diferencia el porcentaje entregado del facturado y permite entregas parciales, hold y cierre del remanente [D: O01, O04].

**Descubrimiento [A]:** un tablero lineal `recibido → preparación → despacho → entregado → facturado` es útil para comunicar progreso, pero **no** alcanza como modelo transaccional: facturación, pago, preparación, entrega y devolución pueden evolucionar parcialmente y en paralelo. Un mismo pedido puede tener varias líneas, entregas y facturas.

## A. Objetivos y problemas que resuelve

| Problema | Capacidad OMS | Evidencia |
|---|---|---|
| Pedido entra por varios canales y se pierde | Registrar pedido con identificador y origen | [A, ámbito OMS; O03 documenta gestión centralizada] |
| Cliente pide cambio cuando ya lo están preparando | Restricciones de cambio y compensación | [D: O02] |
| Falta artículo o no se puede prometer fecha | Backorders, bloqueos, asignación y excepciones | [D: O06, O10] |
| Entrega parcial no debe cerrar el pedido entero | Seguimiento por línea y documento/porcentaje | [D: O01, O04, O05] |
| Es difícil saber si se entregó, cobró o facturó | Estados independientes de ejecución y finanzas | [D: O01, O04] |
| Cliente devuelve o rechaza mercancía | Devolución con recepción/inspección/disposición | [D: O07, O08] |

## B. Tipos de empresas que lo utilizan

**[A, inferido de procesos observados]** Distribuidores B2B, e-commerce, omnicanal, mayoristas, retail con entrega a domicilio, manufactura bajo pedido, operadores de cumplimiento, empresas de servicios que gestionan solicitudes y organizaciones con entregas parciales. La gestión de pedidos de servicio puede no requerir picking, almacén ni despacho físico.

## C. Usuarios y roles operativos

| Actor | Responsabilidad | Puntos de control |
|---|---|---|
| Capturista/atención/portal B2B | Registrar pedido y preferencias del cliente | Identidad, canal, datos completos |
| Vendedor | Negocia condiciones, confirma cambios permitidos | Precio, descuentos, promesas comerciales |
| Validador/coordinador | Revisa crédito, dirección, restricciones, excepciones | Hold y liberación [O06] |
| Planificador/asignador | Selecciona inventario/sede y fecha prevista | Reservas, backorders, parcialidades |
| Preparador/empacador WMS | Ejecuta trabajo físico | Cantidad realmente preparada, faltantes |
| Transporte/repartidor | Recoge, entrega, reporta incidente | Prueba de entrega y fallos de visita [P] |
| Facturación/finanzas | Genera factura, pago, nota de crédito | Reglas contables/fiscales; no controla picking |
| Supervisor de devoluciones | Autoriza devolución, decide disposición/resultado | Integridad de reembolso vs mercancía |
| Administrador | Configura flujo, prioridades y permisos | Excepciones sin borrar historial |

La separación de roles se observa en los flujos de retenciones de Dynamics y devoluciones de SAP, pero **la matriz exacta se diseña por empresa** [D: O06, O08; A].

## D. Procesos y subprocesos

### D1. Order-to-fulfillment (ruta de referencia) [D: O01, O03, O04, O09]

```mermaid
flowchart LR
    CAP[Capturar pedido] --> VAL[Validar datos, precio y condiciones]
    VAL --> HOLD{Apto para proceso?}
    HOLD -->|No| B[Bloquear / gestionar excepcion]
    B --> VAL
    HOLD -->|Si| PROM[Prometer y liberar demanda]
    PROM --> WMS[Preparar y empacar]
    WMS --> DIS[Despachar]
    DIS --> ENT[Confirmar entrega]
    PROM --> FAC[Facturar segun politica]
    FAC --> PAG[Aplicar cobro / saldo ERP]
```

La rama `facturar` **no indica** que la factura siempre se emita antes o después de la entrega; dependerá de las reglas comerciales y fiscales. Oracle documenta orquestación de tareas como *schedule*, *reserve*, *ship* e *invoice*; ERPNext permite separar entrega y facturación [O01, O04, O09].

1. **Captura:** origen, cliente, contacto, fecha, productos, cantidades, dirección, observaciones, condiciones de pago, instrucciones de facturación y referencias externas [A].
2. **Normalización/validación:** confirmar SKU, unidad, cantidad, precio, dirección, política comercial, duplicados, crédito y capacidad de servicio [A; O06, O10].
3. **Aceptación/promesa:** decidir pedido válido, fecha y fuente de cumplimiento, bajo disponibilidad y políticas de empresa [A; O01, O10].
4. **Liberación:** comunicar demanda a WMS/operación, evitando asumir que liberar significa despachar [D: O09, W01].
5. **Cumplimiento:** picking, packing, expedición, entregas parciales, excepciones; recibir estados y cantidades por línea [D: O01, O03, W04].
6. **Cierre comercial:** verificar saldo de líneas, remanentes cerrados, devoluciones, facturación y pagos según alcance; un pedido puede estar logísticamente finalizado pero financieramente abierto [A; O04].

### D2. Cambios y cancelaciones [D: O02, O04, O06]

- **Antes de liberar:** modificar datos permitidos y recalcular cantidades/precios/fechas [A].
- **Con tareas de cumplimiento activas:** Oracle usa *processing constraints* para determinar quién, qué y cuándo puede cambiarse; evalúa pasos ya realizados y puede ejecutar *order compensation* para adaptar orquestación [O02].
- **Si ya fue despachado:** no presuponer que una edición/cancelación pueda deshacer la entrega física; abrir retorno, reposición o ajuste según caso [D: O02, O07, O08].
- **Cerrar remanente vs cancelar:** ERPNext permite *Close* de cantidad aún no ejecutada sin revertir entregas previas; *Cancel* tiene condiciones respecto a documentos vinculados [O04].
- **Hold:** Dynamics 365 permite bloquear pedidos por dirección, método de pago o revisión de crédito y atribuir liberación a un rol [O06].

### D3. Pedido parcial, backorder y faltantes [D: O01, O04, O10]

```mermaid
flowchart TD
    O[Pedido con varias lineas] --> A[Asignar stock por linea]
    A --> F{Todo disponible?}
    F -->|Si| P[Cumplimiento completo]
    F -->|No| D[Preparar parte disponible]
    D --> R[Remanente pendiente / fecha revisada]
    R --> S{Decision comercial}
    S -->|Esperar| A
    S -->|Cerrar remanente| C[Cerrar saldo pendiente]
    S -->|Sustitucion| V[Revalidar cambio]
    V --> A
```

**[A]** La decisión sobre sustituir artículo, dividir envío, aceptar faltante o comprar para completar pertenece a reglas comerciales/operativas. **No** confundir el faltante detectado por WMS con autorización de cambiar lo comprometido al cliente.

### D4. Devoluciones, quejas y correcciones [D: O07, O08]

1. Registrar solicitud y motivo con documento de referencia (cuando exista).
2. Comprobar elegibilidad, cantidades ya devueltas y política aplicable **[A/P]**.
3. Autorizar o rechazar con explicación y evidencia.
4. Si retornan bienes, recibir físicamente y clasificar condición/inspección.
5. Determinar disposición: reintegración, reparación, cambio, devolución a proveedor o descarte según proceso y producto.
6. Generar crédito/reemplazo/reembolso en el contexto responsable; vincular resultado al caso.

SAP describe orden de devolución → recepción → inspección → seguimiento logístico → crédito/reemplazo; Dynamics describe ingreso, inspección y acciones de disposición [O07, O08]. No se interpreta que **toda** devolución deba recibir crédito automático.

## E. Funciones principales y secundarias

| Núcleo OMS | Adicional/condicional |
|---|---|
| Pedido + líneas y referencias externas | Importación multicanal, portal B2B, repetición de pedidos [A] |
| Validación, hold y liberación | Reglas de crédito, identificación/duplicados [O06] |
| Promesa/selección de fuente | Fecha estimada, backorder, división de pedido [O10] |
| Seguimiento de preparación, despacho y entrega | Eventos de WMS y transporte [O03, O09] |
| Cambios, cancelaciones, excepciones | Compensación y restricciones de cambios [O02] |
| Devolución y enlace con corrección financiera | Inspección, disposición, reemplazo/crédito [O07, O08] |
| Historial de pedido | SLA, alertas, notas, prioridades y estados visibles al cliente [A/P] |

## F. Entidades empresariales [A, candidatos de modelado]

| Entidad | Datos relevantes | Identidad/ciclo distinto |
|---|---|---|
| Pedido | Cliente, origen, fecha, moneda, instrucciones | Agregado comercial candidato |
| Línea de pedido | SKU, unidad, cantidad, precio acordado, descuento | Puede cumplirse y facturarse parcialmente |
| Demanda de cumplimiento | Cantidad por línea, bodega, prioridad | Solicitud hacia WMS |
| Asignación/reserva | Cantidad comprometida, fuente, expiración [P] | No equivale a stock físico |
| Bloqueo (*hold*) | Motivo, política, responsable, vencimiento | Ciclo independiente |
| Excepción de pedido | Tipo, evidencia, severidad, dueño, resolución | Puede impedir etapa específica |
| Entrega/embarque | Referencias a líneas y cantidades | Varias por pedido |
| Prueba de entrega | Receptor/fecha/evidencia y estado | No es factura ni pago |
| Cambio de pedido | Versión o diferencia autorizada, motivo | Puede implicar compensación |
| Devolución/RMA | Causal, línea, cantidad, condición | Ciclo propio, distinto del pedido original |
| Contraparte/cliente | ID estable + instantánea comercial pertinente | Gestionado en CRM/ERP según contexto |
| Factura/pago (referencias) | Documento fuente, importe/estado externo | **No** agregados internos del OMS |

## G. Documentos y registros

- **Entrada comercial:** solicitud, pedido, línea, cotización aceptada, acuerdo de precio/entrega, instrucción especial [D: O04, C09; A].
- **Control:** verificación, bloqueo con causal, cambio/enmienda, excepción, autorización y auditoría [D: O02, O06].
- **Ejecución:** orden de preparación, pick list, packing slip, remisión y expedición [D: W12, O05].
- **Entrega:** referencia a transportista, prueba/confirmación de entrega; forma exacta de prueba es **[P]**.
- **Devolución:** orden de retorno, recepción, inspección, disposición, nota de crédito/reemplazo referenciado [D: O07, O08].
- **Finanzas externas:** factura, cobro y saldo mostrados por referencia, no inventar su contabilización dentro de OMS [A; E03, E06].

## H. Operaciones y transacciones

**Comandos [A]:** crear pedido; validar; confirmar; poner/quitar hold; asignar fuente; liberar línea; cambiar cantidad/fecha/dirección bajo restricciones; dividir envío; suspender; cerrar remanente; cancelar pendiente; registrar falta; solicitar sustitución; consultar preparación; confirmar envío/entrega; iniciar devolución; resolver excepción.

**Eventos empresariales candidatos [A]:** `PedidoCapturado`, `PedidoValidado`, `PedidoBloqueado`, `PedidoLiberado`, `LineaAsignada`, `PreparacionParcialConfirmada`, `FaltanteReportado`, `EnvioConfirmado`, `EntregaConfirmada`, `CambioPedidoAceptado`, `DevolucionAutorizada`, `DevolucionRecibida`. Son **nombres analíticos**, no eventos publicados por Oracle/SAP/Dynamics.

**Regla de responsabilidad [A]:** OMS acepta hechos de terceros pero no debe fabricar `EntregaConfirmada` cuando WMS solo notificó `PickingCompletado`.

## I. Estados y ciclos de vida

**Estados de proveedor [D]:**
- Oracle: estados diferenciados de *sales order*, *order line*, *orchestration process* y *fulfillment task*; las líneas pueden atravesar `Not Started`, `Scheduled`, `Shipped`, `Awaiting Billing`, `Billed`, `Closed`, y `Canceled` en un ciclo descrito [O01].
- ERPNext Sales Order: `Draft`, `To Deliver and Bill`, `To Deliver`, `To Bill`, `Completed`, `On Hold`, `Closed`, `Cancelled`; porcentaje entregado y facturado por separado [O04].
- Dynamics: bloqueos con causal impiden trabajo de almacén mientras estén activos [O06].

**Modelo conceptual HOLAMIGO [A], solo dimensión comercial:**

```mermaid
stateDiagram-v2
    [*] --> Capturado
    Capturado --> Validacion
    Validacion --> Bloqueado: Incumple regla
    Bloqueado --> Validacion: Se corrige y libera
    Validacion --> Aceptado: Cumple regla
    Aceptado --> EnCumplimiento
    EnCumplimiento --> EnCumplimiento: Entrega parcial
    EnCumplimiento --> Cumplido: Resto atendido
    EnCumplimiento --> CerradoParcial: Remanente cancelado
    Capturado --> Cancelado
    Cumplido --> [*]
    CerradoParcial --> [*]
    Cancelado --> [*]
```

**No encajar en este diagrama:** pago, factura, picking, embalaje, devoluciones y reclamaciones. Esas dimensiones tienen estado propio; pueden agregarse en una **vista compuesta**, no en un enum universal [A; O01, O04].

## J. Validaciones y reglas de negocio

| Regla | Soporte / carácter | Variable por organización |
|---|---|---|
| Cambio sujeto a quién/qué/cuándo y paso de fulfillment | [D: O02] | Permisos, etapa, ruta de compensación |
| Hold impide continuar envío/almacén | [D: O06] | Motivos, quién libera, reserva durante hold |
| Línea y orden con seguimiento separado | [D: O01] | Reglas de agregación del estado cabecera |
| Entrega/facturación parcial | [D: O04, O05] | Cierre de remanente, mínimo de entrega |
| Backorder de cantidades no entregadas | [D: O10] | Fecha y compromiso ante cliente |
| Devolución vinculada a inspección y disposición | [D: O07, O08] | Plazos, condición y política de créditos |
| Precio y descuento consistentes con acuerdo | [A; C09] | Lista de precios, promociones, autorizaciones |
| Dirección, contacto y preferencias al confirmar | [A/P] | Campos obligatorios por canal y tipo de entrega |
| Identificación externa para evitar duplicados | [A/P] | Canal, reenvíos y origen de captura |
| Límite de devoluciones por cantidad entregada | [A/P] | Tratamiento de regalos, garantías y cambios |

## K. Excepciones y errores operativos

| Excepción | Tratamiento razonable, sin afirmar universalidad |
|---|---|
| Stock menor que pedido | Crear falta/backorder y decidir entrega parcial, otra sede o compra [A; O10] |
| Crédito excedido, método de pago/dirección sin verificar | Hold documentado, responsable de liberarlo [D: O06] |
| Cliente modifica tras comenzar picking | Aplicar restricción; solicitar compensación/replanificación si se permite [D: O02] |
| Preparación con SKU equivocado | Incidente desde WMS; rearmar o revalidar sin editar venta silenciosamente [A; W01] |
| Entrega fallida o incompleta | Marcar excepción; reintento/devolución con evidencia [P: política del operador] |
| Factura ya emitida y cliente cambia datos | Derivar al proceso de corrección fiscal, no editar factura por OMS [P: validación país] |
| Cliente cancela cuando ya salió mercancía | Proceso de retorno/compensación, no eliminación de movimientos [D: O02, O08] |
| Devolución dañada | Inspección y disposición antes de reincorporar a vendible [D: O07, O08] |
| Pedido repetido por WhatsApp/portal | Revisar identificadores, fuente e intención; evitar duplicidad [A/P] |
| Evento de entrega llega antes del evento de packing por desfase | Reconciliar evidencias/orden de eventos sin falsificar tiempos [A/P] |

## L. Relaciones con otros sistemas

```mermaid
flowchart LR
    CRM[CRM: cliente / condicion comercial] --> OMS[OMS: promesa / pedido]
    PIM[Catalogo: producto] --> OMS
    OMS --> WMS[WMS: ejecucion fisica]
    WMS --> OMS
    OMS --> ERP[ERP: factura / cobro / cartera]
    ERP --> OMS
    TMS[Transporte: prueba de entrega] --> OMS
```

- **CRM→OMS:** identificación del cliente, contactos, dirección válida e historial; el OMS conserva *snapshot* de condiciones acordadas [A; C01, O04].
- **OMS→WMS:** demanda liberada por línea, prioridad, fuente y restricciones; WMS devuelve cantidades reales y faltantes [D: O09, W01].
- **OMS↔ERP:** pedido comercial puede originar factura, pero seguimiento financiero es otra responsabilidad [D: O04, E06].
- **OMS↔TMS/operador:** guía y prueba de entrega son evidencia de distribución, no salida de almacén [A/P].
- **OMS↔compras:** faltante puede producir solicitud/requisición, no pago automático [A; E01].

## M. Funcionalidades configurables

| Configuración | Fuente | Límite |
|---|---|---|
| Motivos de hold y rol que los levanta | [D: O06] | Autorización no equivale a borrar bloqueo sin causa |
| Procesos y pasos de orquestación | [D: O01, O09] | Propios de Oracle y la integración conectada |
| Restricciones a cambios por etapa/atributo/rol | [D: O02] | Respuestas distintas después de despacho |
| Reglas de cierre, parcialidades y modificaciones permitidas | [D: O04] | No existe un único flujo para todos los comercios |
| Política de backorder y fechas | [A; O10] | Negociación comercial/cliente |
| Prioridad, SLA, notificaciones y canal | [A/P] | Política de microapp, no capacidad universal probada |
| Política de devoluciones, inspecciones, créditos | [A; O07, O08] | También legislación y sector [P] |

## N. Funcionalidades que necesitan lógica propia en HOLAMIGO [A]

1. **Buzón multicanal:** pedido manual, portal B2B o referencias de WhatsApp sin confundir mensaje de consulta con orden confirmada.
2. **Motor de validación:** datos de cliente, líneas, condiciones, disponibilidad, crédito y duplicados por canal, con errores específicos.
3. **Orquestación ligera:** derivar tareas a roles e incorporar eventos reales de WMS, transporte y facturación; no imponer el flujo de Oracle completo.
4. **Estados compuestos:** vista comercial legible mientras persisten dimensiones independientes (captura, validación, preparación, entrega, facturación, cobro).
5. **Faltantes desde todos los puntos:** de pedido, recepción, conteo, picking; unir el incidente, pero **distinguir** remedio de cada contexto.
6. **Preferencias persistentes con historial:** instrucciones de entrega/facturación y cambios rastreables por pedido y fecha.
7. **Gestión de cambios:** versionar compromiso y evitar editar en silencio cantidades/condiciones después de ejecución.
8. **Portal de cliente:** reordenar, consultar estado, historial, solicitudes y promociones bajo reglas transparentes **[A/P]**; no inventar funciones de todo OMS.
9. **Devolución coordinada:** solicitud comercial ≠ recepción física ≠ crédito financiero.

## 2. Microapps candidatas y límites DDD [A]

| Microapp | Autoridad principal | No debe apropiarse de |
|---|---|---|
| Gestor de pedidos | Captura, validación, estado de pedido/línea | Stock físico ni movimientos de banco |
| Bandeja de preparación | Asignación de trabajo sobre pedido | Conciliación de facturas |
| Entregas | Ruta/confirmaciones/prueba de recepción | Cierre contable o creación de stock |
| Devoluciones | Autorización comercial y caso de retorno | Recepción WMS o nota crédito ERP como hecho inventado |
| Buzón B2B | Autenticación y autoservicio de pedidos | Editar documentos fiscales ya emitidos sin proceso |
| Faltantes | Incidente, clasificación y derivación | Compras automáticas sin política y autorización |

**Contextos candidatos:** `PedidosComerciales`, `PromesaYAsignacion`, `Cumplimiento`, `Devoluciones`, `AtencionExcepciones`. Microapp y bounded context **no** son equivalentes 1:1.

## 3. Caso de prueba conceptual (hipotético)

Un distribuidor recibe un pedido de 15 cajas. Hay 10 listas para hoy y cinco para mañana. Las primeras 10 se preparan y despachan, el cliente solicita sustituir las otras cinco por otro empaque, y el área financiera ya facturó 10. **El diseño correcto debe conservar**: original solicitado, compromiso modificado autorizado, entrega parcial, facturación parcial, remanente, responsable de cambio e incidencia si la sustitución no es aprobada. No resolverlo con el único estado `en reparto`.

## 4. Pendientes para entrevistas y pruebas [P]

- ¿En qué momento un pedido de WhatsApp es orden firme y quién confirma cantidad/precio?
- ¿Se reserva existencias al capturar, validar, cobrar o liberar? ¿Qué hace el sistema si cambia el stock?
- ¿Se permite sustituir, dividir, cancelar o reformar una línea luego del picking, envío o factura?
- ¿Quién es responsable del comprobante de entrega? ¿Qué prueba es suficiente y cuándo vence un SLA?
- ¿Política real de devoluciones/garantías y qué parte debe validar DIAN?

**Fuentes clave:** [O01]–[O10], [W01], [W04], [E03], [E06], [C01], [C09]. Índice en [06-SOURCES.md](06-SOURCES.md).

## Referencias oficiales utilizadas en este documento

Las etiquetas `[Oxx]`, `[Wxx]`, `[Exx]` y `[Cxx]` del texto se resuelven en estos enlaces primarios. La documentación de proveedor describe una función particular; no constituye una especificación universal de HOLAMIGO.

- **[O01] Oracle Fusion — Order Management Statuses:** https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26a/fauom/order-management-statuses.html
- **[O02] Oracle Fusion — How Order Management Processes Change Orders:** https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26a/fauom/how-order-management-processes-change-orders.html
- **[O03] Oracle Fusion — Monitor Order Fulfillment:** https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26d/fauom/monitor-order-fulfillment.html
- **[O04] ERPNext — Sales Order:** https://docs.frappe.io/erpnext/sales-order
- **[O05] ERPNext — Delivery Note:** https://docs.frappe.io/erpnext/delivery-note
- **[O06] Microsoft Dynamics 365 — Manage order holds:** https://learn.microsoft.com/en-us/dynamics365/supply-chain/sales-marketing/tasks/manage-order-holds
- **[O07] Microsoft Dynamics 365 — Sales returns:** https://learn.microsoft.com/en-us/dynamics365/supply-chain/sales-marketing/sales-returns
- **[O08] SAP S/4HANA — Customer Returns Processing:** https://help.sap.com/docs/SAP_S4HANA_ON-PREMISE/7b24a64d9d0941bda1afa753263d9e39/ef17554b70b946e588cf4fb378fa4622.html
- **[O09] Oracle Fusion — Task Services:** https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26d/faiom/task-services.html
- **[O10] Microsoft Dynamics 365 — Sales and marketing overview:** https://learn.microsoft.com/en-us/dynamics365/supply-chain/sales-marketing/overview-sales-marketing
- **[W01] Microsoft Dynamics 365 — Warehouse management overview:** https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-management-overview
- **[W04] Microsoft Dynamics 365 — Packing work:** https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/packing-work
- **[E03] ERPNext — Payment Entry:** https://docs.frappe.io/erpnext/payment-entry
- **[E06] ERPNext — Accounting Entries:** https://docs.frappe.io/erpnext/accounting-entries
- **[C01] ERPNext — Difference between Lead, Contact, and Customer:** https://docs.frappe.io/erpnext/difference_between_lead_contact_and_customer
- **[C09] Microsoft Dynamics 365 Sales — Manage quote, order, and invoice:** https://learn.microsoft.com/en-us/dynamics365/sales/sales-transactions
- **[APQC] APQC — Process Frameworks:** https://www.apqc.org/process-frameworks
- **[APQC-RULES] APQC — PCF Business Rules:** https://www.apqc.org/sites/default/files/files/PCF%20Collateral/PCF%20Business%20Rules.pdf

**Pendiente de verificación:** edición/versión efectiva de cada proveedor, licencias, parametrización, contratos de integración, políticas internas, evidencia de entrega y tratamiento fiscal colombiano. La investigación no incluyó pruebas productivas ni entrevistas.
