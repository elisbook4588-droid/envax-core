# Investigación WMS — HOLAMIGO CORE

**Alcance:** Warehouse Management System (WMS): inventario operativo, ubicaciones, recepción, putaway, conteos cíclicos, picking, packing y movimientos internos.  
**Tipo:** investigación de dominio para bounded contexts/microapps. No prescribe Laravel, tablas, endpoints ni implementación concreta.  
**Evidencia:** se separan prácticas generales de capacidades particulares de proveedor. Lo no confirmado para HOLAMIGO CORE queda como **Pendiente de verificación**.

## 1. Objetivos y límites

WMS transforma una necesidad logística autorizada en trabajo ejecutable dentro del almacén y mantiene trazabilidad física por ubicación, estado, lote/serie y unidad logística. El ERP puede ser autoridad financiera o comercial; el WMS gobierna el detalle operativo de dónde está el stock, qué tarea debe realizarse y qué se confirmó físicamente.

Objetivos: conocer saldo físico y disponible; recibir contra expectativa o excepción autorizada; dirigir putaway y movimientos; ejecutar reposición, picking, packing y despacho; contar y resolver diferencias con auditoría; impedir asignación de stock bloqueado/no inspeccionado; y emitir eventos consumibles por otros contextos.

APQC PCF sirve para definir, gobernar y comparar procesos; no es un modelo de datos ni funcionalidad de un proveedor. [APQC, PCF Business Rules](https://www.apqc.org/sites/default/files/files/PCF%20Collateral/PCF%20Business%20Rules.pdf)

**Fuera de alcance:** compras, ventas, facturación, contabilidad, transporte externo, producción, calidad como contexto completo, comercio exterior y mantenimiento. WMS integra esos contextos, pero no absorbe sus reglas.

## 2. Empresas, almacenes y ubicaciones

Una **empresa** es la unidad legal/organizacional que posee, compra, vende o contabiliza inventario. Cada operación debe resolver empresa propietaria, almacén, reglas de disponibilidad, documento origen/destino y permisos.

**Pendiente de verificación:** stock multiempresa en un mismo almacén, consignación y separación por propietario/cliente en HOLAMIGO CORE.

Un **almacén** es el sitio logístico; una **ubicación** es el punto direccionable para recibir, almacenar, contar, recoger, embalar, hacer staging o despachar. Puede existir jerarquía almacén > zona > pasillo > estantería > nivel > bin. ERPNext documenta una jerarquía donde “Warehouse” también representa ubicaciones anidadas; es una elección de producto, no definición universal. [ERPNext, Warehouse](https://docs.frappe.io/erpnext/v14/user/manual/en/stock/warehouse)

Cada ubicación necesita propósito y restricciones: recepción, cuarentena, almacenamiento, picking, staging, packing, despacho, devoluciones, scrap o tránsito. Dynamics 365 usa directivas de ubicación para pick/put, putaway, reposición y producción. [Microsoft, location directives](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/create-location-directive)

## 3. Roles

| Rol | Responsabilidad | Restricción por defecto |
|---|---|---|
| Administrador WMS | Maestros, estrategias y parámetros | No aprobar sus propias diferencias |
| Supervisor | Priorizar trabajo y resolver excepciones | No cambiar maestros sin permiso |
| Receptor | Registrar carga, cantidades, lotes/series y daños | No ajustar saldo arbitrariamente |
| Operador putaway | Confirmar ubicación destino | No confirmar destino no autorizado |
| Contador | Capturar conteo | No aprobar diferencias propias sobre umbral |
| Picker | Ejecutar picking y declarar faltantes | No sobrepicking no autorizado |
| Empacador | Consolidar bultos, peso, dimensiones y etiquetas | No cerrar bulto inconsistente |
| Despacho | Confirmar staging/carga/handoff | No marcar salida sin condiciones |
| Auditor | Revisar trazabilidad y ajustes | No operar sin rol operativo |

Dynamics 365 puede requerir revisión de supervisor para ajustes de conteo. [Microsoft, warehouse workers](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/manage-warehouse-workers)

## 4. Procesos

### 4.1 Recepción y putaway

Flujo: expectativa (orden de compra, transferencia, ASN, devolución o no anunciada) → llegada/muelle → verificación de producto, cantidad, lote/serie, vencimiento, estado y daño → recepción, inspección o cuarentena → trabajo de putaway o política de no-putaway → confirmación de destino → disponibilidad según estado.

Dynamics 365 documenta recepción por license plate, carga o ítem; el registro puede dejar stock en muelle mientras un trabajo lo mueve a almacenamiento. También permite políticas que evitan crear putaway en ubicaciones/procesos concretos. [Microsoft, inbound load handling](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/inbound-load-handling) [Microsoft, work policies](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-work-policies)

SAP EWM separa inbound delivery, goods receipt, creación de warehouse task y confirmación de la tarea. [SAP, inbound delivery process](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/f41048b9ca054326bb9774db1d46e866/88ad54fa2c9044b7b5406a511783589e.html)

**Regla de diseño:** “recibido” no equivale automáticamente a “almacenado” ni a “disponible para promesa”.

### 4.2 Conteos cíclicos

El ciclo es generar trabajo → contar → revisar diferencia → aprobar/postear ajuste. Dynamics 365 permite generación por umbral o plan, captura en dispositivo y estado “Pending review” para diferencias. [Microsoft, cycle counting](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/cycle-counting)

SAP EWM soporta inventario por bin o producto, procedimientos periódicos, continuos y cycle counting, con integración para postear diferencias al ERP. [SAP, physical inventory](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/7a6fc3d598d140b0988065937035fff6/4cb4e7d54c1f1921e10000000a15822b.html)

**Regla de diseño:** contar es una operación con evidencia y aprobación, no editar directamente el saldo.

### 4.3 Picking

Picking convierte demanda liberada en trabajo para extraer unidades desde ubicaciones elegibles. Puede ser por pedido, ola, cluster, zona, ruta o prioridad. ERPNext modela Pick List y documenta selección FIFO y, para lotes, preferencia por vencimiento cercano; son capacidades concretas de ERPNext, no reglas universales. [ERPNext, Pick List](https://docs.frappe.io/erpnext/pick-list)

Dynamics 365 documenta cluster picking, agrupación de líneas y excepciones como over-picking, short pick, reasignación y cancelación. [Microsoft, warehouse management overview](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-management-overview)

### 4.4 Packing, staging y despacho

Packing consolida lo recogido en bultos/unidades logísticas y registra contenido, peso, dimensiones, empaque y etiqueta. ERPNext permite varios Packing Slips para un Delivery Note y contenidos/pesos por caja. [ERPNext, Packing Slip](https://docs.frappe.io/erpnext/packing-slip)

Dynamics 365 usa packing work para contenedores outbound y envíos parciales. [Microsoft, packing work](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/packing-work) SAP EWM define work centers para packing, pesaje, conteo e inspección. [SAP, work center](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/7a6fc3d598d140b0988065937035fff6/d1cccb53ad377114e10000000a174cb4.html)

## 5. Bounded contexts / microapps

| Contexto | Responsabilidad | Regla no reutilizable sin decisión |
|---|---|---|
| **Inventory Position** | Saldo por SKU, ubicación, lote/serie, unidad, propietario y estado | ATP comercial, valoración y costo son externos |
| **Warehouse Topology** | Almacenes, zonas, ubicaciones, capacidades y work centers | “Picking” no implica igual política en todos |
| **Inbound** | Expectativas, recepción, discrepancias, cuarentena y handoff a putaway | Tolerancias, inspección y cross-docking dependen del caso |
| **Warehouse Work** | Tareas put/pick/move/replenish/count/pack/load | Secuencia y prioridad dependen de layout y operación |
| **Inventory Control** | Conteos, diferencias, ajustes, bloqueos y auditoría | Umbrales y aprobaciones dependen de riesgo/producto |
| **Outbound Fulfillment** | Liberación, picking, packing, staging y despacho | Promesa, cliente y flete pertenecen fuera de WMS |
| **Integration Gateway** | Contratos idempotentes y eventos externos | Cada integración conserva claves y reintentos propios |

## 6. Entidades y relaciones

Entidades: empresa/propietario; almacén, zona, ubicación y perfil; producto/UOM/lote/serie/vencimiento; unidad logística; saldo y estado; documento fuente; recepción; tarea; ola/cluster; conteo y diferencia; bulto; staging/carga; excepción y aprobación.

\`\`\`mermaid
flowchart LR
  Source[Documento fuente] --> Inbound[Recepción]
  Inbound --> Dock[Ubicación recepción]
  Dock --> Put[Trabajo putaway]
  Put --> Stock[Saldo por ubicación/atributos]
  Stock --> Count[Conteo cíclico]
  Count --> Review[Revisión y ajuste]
  Source --> Release[Liberación outbound]
  Release --> Pick[Trabajo picking]
  Pick --> Pack[Packing / bultos]
  Pack --> Stage[Staging / carga]
  Stage --> Dispatch[Despacho]
  Stock --> Move[Movimiento interno]
  Move --> Stock
\`\`\`

## 7. Documentos y registros

Documentos confirmados deben ser inmutables o corregirse por reversa/amendment, conservando quién, cuándo, desde dónde, hacia dónde y por qué. ERPNext exige cancelar/amendar una Stock Entry sometida para actualizarla. [ERPNext, Stock Entry](https://docs.frappe.io/erpnext/stock-entry)

Registros mínimos: inbound expectation/ASN; receipt; putaway task; move task; pick task/list; pack/bulto; count document/task; adjustment; exception; dispatch confirmation. Cada uno distingue intención, ejecución, confirmación y corrección.

## 8. Operaciones y transacciones

Operaciones: receive, putaway, move, replenish, reserve/allocate, pick, pack, stage, load/dispatch, count, adjust, block/unblock y cancel/reverse.

ERPNext agrupa receipt, issue, transfer y repack en Stock Entry; sirve como referencia, pero HOLAMIGO debe decidir si repack pertenece a WMS o manufactura. [ERPNext, Stock Entry](https://docs.frappe.io/erpnext/stock-entry)

## 9. Estados y ciclos

- **Tarea:** Creada → Liberada → Asignada → En ejecución → Confirmada → Cerrada; alternativas Bloqueada, Excepción, Cancelada, Revertida.
- **Recepción:** Esperada → En muelle → Registrada → Inspección/cuarentena → A putaway → Almacenada → Disponible.
- **Outbound:** Demanda liberada → Asignada → Picking → Parcial → Completa → Packing → Staging → Despachada.
- **Conteo:** Planificado → Trabajo creado → Contado → Pendiente de revisión → Aprobado/rechazado → Ajustado → Cerrado.

Una salida comercial no debe marcarse como despachada sólo porque se creó una Pick List. Dynamics 365 evidencia revisión explícita de diferencias con Pending review. [Microsoft, cycle counting](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/cycle-counting)

## 10. Validaciones y reglas

1. Producto, UOM y ubicación existen y están activos.
2. Cantidad respeta precisión y unidad.
3. Lote/serie/vencimiento son obligatorios cuando la política lo exige.
4. No se confirma desde ubicación sin saldo suficiente y elegible.
5. Stock bloqueado, cuarentena o vencido no se asigna sin autorización.
6. Cada movimiento tiene referencia de origen y es idempotente.
7. Confirmación registra operador, dispositivo/estación, timestamp y ubicación.
8. Diferencia de conteo tiene motivo y aprobación si supera umbral.
9. Bulto cerrado no se modifica silenciosamente.
10. Sobre-entrega, faltante, daño, sustitución y short pick son excepciones explícitas.
11. Transacción confirmada no se elimina.
12. Reserva no equivale a confirmación física.
13. Concurrencia impide doble picking de la misma cantidad.
14. Se separan cantidad física, reservada, en tarea y disponible.

FIFO/FEFO, tolerancias, bloqueo, directivas y creación de trabajo son parametrizables. [Microsoft, location directives](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/create-location-directive) [Microsoft, work policies](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-work-policies)

## 11. Excepciones

| Excepción | Decisión | Evidencia |
|---|---|---|
| Sobre-entrega/faltante | aceptar, rechazar, parcial o backorder | cantidad y autorización |
| Daño | cuarentena, devolución o scrap | inspección y motivo |
| Lote/serie incorrecto | bloquear y corregir identidad | escaneo y trazabilidad |
| Ubicación llena | redirigir o crear tarea alternativa | destino y motivo |
| Short pick | reasignar, sustituir o cancelar | cantidad y usuario |
| Diferencia de conteo | recuento, ajuste o investigación | conteos y aprobación |
| Unidad logística rota | desarmar/reempacar | relación padre/hijo |
| Mensaje duplicado | deduplicar por clave idempotente | mensaje/respuesta |
| Concurrencia | revalidar saldo y resolver conflicto | versión y decisión |

Microsoft trata las excepciones de picking como parte normal del proceso y documenta over-picking, short picking, reallocation y cancelación. [Microsoft, warehouse management overview](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-management-overview)

## 12. Integraciones

**Entradas:** producto/UOM/lote/serie; compras y transferencias; pedidos liberados; devoluciones; ASN; calidad; reservas/prioridades autorizadas.  
**Salidas:** receipt confirmado; putaway/movimiento; disponibilidad/bloqueo; picking parcial/completo; packing y bultos; staging/carga/despacho; diferencias/ajustes; excepciones.

SAP EWM recibe mensajes externos para crear warehouse requests, base de tareas de putaway/picking y goods movements. [SAP, warehouse request](https://help.sap.com/docs/SAP_EXTENDED_WAREHOUSE_MANAGEMENT/25cf88dfa94c49e4a440f3f1d752b8a1/39cecb53ad377114e10000000a174cb4.html?version=7.0.2)

**Pendiente de verificación:** sistema maestro de productos, órdenes, clientes, transporte y contabilidad; autoridad del inventario global; operación offline; license plates/handling units; trazabilidad requerida.

## 13. Configuración

Debe ser explícita y versionable: calendarios/turnos; almacenes/zonas/ubicaciones; capacidades y perfiles; UOM; lotes/series/vencimiento; estados y bloqueos; recepción/inspección/putaway; directivas; oleadas/clusters; reposición; packing/etiquetas; conteos/umbrales/tolerancias; excepciones; dispositivos; roles/segregación; integraciones, idempotencia, reintentos y dead-letter.

En Dynamics 365, cycle counting configura umbrales/planes, perfiles, parámetros, menús móviles y usuarios de trabajo. [Microsoft, cycle counting prerequisites](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/cycle-counting) En SAP EWM, physical inventory requiere áreas configuradas e integración para postear diferencias. [SAP, physical inventory](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/7a6fc3d598d140b0988065937035fff6/4cb4e7d54c1f1921e10000000a15822b.html)

## 14. Lógica propia propuesta para HOLAMIGO CORE

1. **Ledger de movimientos:** saldo deriva de movimientos confirmados; tarea abierta no altera stock físico confirmado.
2. **Intención vs hecho:** reserva, asignación y trabajo son intención; receipt/pick/pack/move/dispatch son hechos.
3. **Doble dimensión:** confirmación registra origen y destino cuando aplica.
4. **Disponibilidad por estado:** on_hand, reserved, in_task, available, blocked y quarantine son conceptos distintos.
5. **Idempotencia:** repetir mensaje o confirmación no duplica stock.
6. **Corrección compensatoria:** no editar confirmados; usar reversa, ajuste o tarea compensatoria.
7. **Frontera estricta:** WMS no decide precio, impuesto, factura, promesa comercial ni costo contable.
8. **Políticas locales:** FIFO/FEFO, tolerancias, prioridades, ubicaciones alternativas y aprobaciones son por empresa/almacén/proceso/producto.
9. **Auditoría operacional:** escaneo, operador, dispositivo, timestamp, motivo y estado son datos de dominio.
10. **Eventos semánticos:** publicar ReceiptConfirmed, PutawayConfirmed, PickConfirmed, PackClosed, CountAdjusted y DispatchConfirmed sólo tras confirmación válida.

**Pendiente de verificación:** nombres de eventos, autoridad por contexto, modelo multiempresa, license plates/handling units, reglas de calidad, operación offline y trazabilidad legal.

## Referencias primarias

- [APQC — PCF Business Rules](https://www.apqc.org/sites/default/files/files/PCF%20Collateral/PCF%20Business%20Rules.pdf)
- [ERPNext — Warehouse](https://docs.frappe.io/erpnext/v14/user/manual/en/stock/warehouse)
- [ERPNext — Stock Entry](https://docs.frappe.io/erpnext/stock-entry)
- [ERPNext — Pick List](https://docs.frappe.io/erpnext/pick-list)
- [ERPNext — Packing Slip](https://docs.frappe.io/erpnext/packing-slip)
- [Microsoft Learn — Warehouse management overview](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-management-overview)
- [Microsoft Learn — Inbound load handling](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/inbound-load-handling)
- [Microsoft Learn — Cycle counting](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/cycle-counting)
- [Microsoft Learn — Location directives](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/create-location-directive)
- [Microsoft Learn — Work policies](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-work-policies)
- [Microsoft Learn — Packing work](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/packing-work)
- [SAP Help — Inbound delivery process](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/f41048b9ca054326bb9774db1d46e866/88ad54fa2c9044b7b5406a511783589e.html)
- [SAP Help — Warehouse request](https://help.sap.com/docs/SAP_EXTENDED_WAREHOUSE_MANAGEMENT/25cf88dfa94c49e4a440f3f1d752b8a1/39cecb53ad377114e10000000a174cb4.html?version=7.0.2)
- [SAP Help — Physical inventory](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/7a6fc3d598d140b0988065937035fff6/4cb4e7d54c1f1921e10000000a15822b.html)
- [SAP Help — Work center](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/7a6fc3d598d140b0988065937035fff6/d1cccb53ad377114e10000000a174cb4.html)
