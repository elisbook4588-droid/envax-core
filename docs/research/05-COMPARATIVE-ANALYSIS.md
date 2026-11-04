# HOLAMIGO CORE · Fase 1 · 05 — Análisis comparativo ERP/WMS/OMS/CRM

**Corte:** 2026-11-03. **Propósito:** síntesis crítica de `01-ERP.md`, `02-WMS.md`, `03-OMS.md` y `04-CRM.md`; no es una especificación de implementación.

## Convención de evidencia

Los documentos de entrada usan `[D]`, `[A]` y `[P]`. En este documento se armonizan como:

- **[G] General:** práctica o invariante empresarial que aparece en más de un dominio o que es independiente del proveedor.
- **[V] Proveedor:** capacidad, nombre, estado o regla observada en un producto concreto; no se universaliza.
- **[T] Taxonomía:** clasificación de procesos/capacidades, útil para ordenar el lenguaje, no una regla transaccional.
- **[P] Pendiente:** requiere entrevista, política, jurisdicción, versión/licencia o prueba antes de decidir.

La marca no transforma una inferencia en hecho: cuando una conclusión es diseño candidato para HOLAMIGO se explicita como propuesta [G] de modelado, no como funcionalidad ya existente.

## 1. Resumen ejecutivo

ERP, WMS, OMS y CRM no son cuatro variantes del mismo “módulo de operaciones”. Son contextos que observan una misma empresa desde preguntas distintas:

| Sistema | Pregunta que responde | Hecho del que es autoridad | Lo que no debe inventar |
|---|---|---|---|
| CRM | ¿Con quién estamos relacionándonos y qué negocio potencial existe? | identidad/relación comercial, actividad y oportunidad | pedido firme, stock, saldo o pago |
| OMS | ¿Qué comprometimos con el cliente y cómo progresa cada línea? | pedido, compromiso, hold, cambio, remanente y devolución comercial | existencia física, factura, conciliación o entrega no confirmada |
| WMS | ¿Qué ocurrió físicamente y dónde? | saldo operativo por ubicación/atributos y tareas confirmadas | precio, promesa, factura, costo o crédito |
| ERP | ¿Qué obligación, fondo o efecto financiero se reconoció? | factura, pago, aplicación, asiento, caja y conciliación según alcance | recepción física o intención comercial |

La reutilización sana no consiste en copiar tablas o enums entre los cuatro. Consiste en compartir **referencias, vocabulario mínimo, contratos de hechos confirmados, trazabilidad e idempotencia**, manteniendo invariantes locales. Por ejemplo, `cliente`, `producto`, `movimiento`, `estado` y `cerrado` parecen comunes, pero significan cosas distintas dentro de cada frontera.

## 2. Patrones empresariales compartidos candidatos a microapps

### 2.1 Patrones realmente transversales

| Patrón | Forma reusable [G] | Invariante que sí puede compartir | Lo que debe parametrizarse o quedar local |
|---|---|---|---|
| Identidad organizacional | Empresa, sede, usuario, rol y contraparte referenciados | todo hecho tiene propietario/empresa, autor y contexto | una persona puede representar varias cuentas; cliente, proveedor y contacto no son el mismo agregado [P] |
| Documento + líneas | Cabecera, líneas, cantidades, referencias, versión | la línea puede avanzar parcialmente y debe ser rastreable | líneas de pedido, recepción, factura, pick y oportunidad tienen semánticas distintas |
| Intención vs. hecho | solicitud/reserva/tarea frente a confirmación | una intención no cambia por sí sola el hecho externo | una reserva OMS no es stock WMS; una orden ERP no es recepción |
| Estado por dimensión | ciclos independientes y vista compuesta | no usar un único `completado` para procesos paralelos | estados, transiciones y autoridad son propios de cada contexto |
| Trazabilidad | actor, timestamp, origen, motivo, evidencia, correlación | hechos confirmados no se borran silenciosamente | retención, firma, evidencia legal y granularidad [P] |
| Excepción como trabajo | incidente tipado, dueño, severidad, resolución | no ocultar discrepancias ni aprobar implícitamente | tolerancias, SLA y aprobadores por proceso |
| Corrección compensatoria | reversa, enmienda, ajuste o nueva versión | preservar el hecho original y explicar el cambio | no todo contexto permite la misma reversa; factura y stock tienen reglas particulares |
| Idempotencia y duplicados | clave de origen, correlación, reintentos y deduplicación | repetir un mensaje no duplica un hecho | la clave y ventana de deduplicación dependen del canal [P] |
| Segregación de funciones | capturar, aprobar, ejecutar, revisar, auditar | quien ejecuta no debe aprobar su excepción sensible | matriz organizacional, umbrales y permisos [P] |
| Integración por hechos | publicar hechos confirmados y consumir referencias | el consumidor no fabrica una confirmación que no recibió | sincronía, reintentos, orden eventual y dueño de cada dato [P] |

Estos patrones pueden sostener microapps o librerías de dominio, pero no obligan a extraer un servicio por fila. La separación es útil cuando hay lenguaje, autoridad e invariantes propios; no cuando solo se está particionando CRUD [G; T].

### 2.2 Candidatas reutilizables, con límites

1. **Identidad y referencias maestras:** resolver empresa, sede, persona, organización, producto/UOM y referencias externas. Debe entregar identificadores y snapshots; no absorber CRM, catálogo ni contabilidad [G/P].
2. **Workflow de aprobación y excepciones:** gestionar solicitud, decisión, motivo, evidencia, vencimiento y escalamiento. No decide si una factura, cantidad o ajuste es válido: cada contexto aporta su política [G].
3. **Audit trail:** registrar quién, cuándo, antes/después, causa y correlación. Es transversal como capacidad, no como permiso para reescribir el lenguaje de todos [G].
4. **Inbox/integration gateway:** recibir mensajes, deduplicar, reintentar, enviar a dead-letter y exponer estado de integración. No debe convertirse en autoridad de pedidos, stock o pagos [G/P].
5. **Document lineage:** enlazar solicitud → documento → hecho → corrección y permitir lectura cruzada. La relación es reusable; el significado de cada documento no [G].
6. **Agenda/tareas operativas:** asignar trabajo, prioridad y vencimiento. Una tarea CRM, una tarea WMS y una tarea de compensación OMS no comparten necesariamente SLA ni transición [G].
7. **Reporting/read models:** consolidar vistas de pedido, preparación, entrega y saldo. Es una proyección; no debe escribir en los agregados fuente [G].

## 3. Similitudes aparentes que no deben fusionarse

| Parecen iguales | Diferencia de dominio | Regla de no reutilización |
|---|---|---|
| `Cliente` en CRM, OMS y ERP | CRM relaciona una persona/organización; OMS necesita snapshot de condiciones del pedido; ERP necesita tercero de facturación/cobro | compartir ID y referencias, no un agregado con todas las reglas [G] |
| `Producto` en CRM, OMS, WMS y ERP | CRM puede mostrar interés; OMS vende una unidad/precio; WMS mueve SKU/UOM/lote/serie; ERP valora/imputa | catálogo/identidad común, políticas locales por contexto [G/P] |
| `Movimiento` | caja mueve dinero declarado; pago mueve/aplica fondos; WMS mueve stock; CRM registra interacción | nunca compartir una regla basada solo en signo, fecha o “origen/destino” [G] |
| `Reserva` | OMS promete/asigna demanda; WMS puede reservar saldo elegible; ERP puede comprometer presupuesto | no equivale automáticamente a stock físico, entrega ni pago [G] |
| `Entrega` | WMS confirma despacho físico; transporte confirma recepción; OMS compone cumplimiento; ERP puede facturar | cada hecho requiere su propia evidencia y autoridad [G] |
| `Cierre` | CRM cierra oportunidad; OMS cierra remanente; WMS cierra tarea; ERP cierra sesión/periodo | no usar `Closed` como transición universal [V → G] |
| `Aprobación` | puede liberar hold, aprobar diferencia de conteo, autorizar egreso o aceptar devolución | mismo verbo, distinto riesgo, evidencia y efecto [G] |
| `Documento` | un pedido compromete; una factura reconoce deuda; una recepción prueba cantidad; una actividad registra interacción | el vínculo documental no transfiere efectos entre contextos [G] |
| `Estado` | estado cabecera puede resumir muchas líneas y ejes | no derive estados financieros/físicos por heurística de una etiqueta comercial [G] |
| `Excepción` | faltante WMS, hold OMS, discrepancia de factura y duplicado CRM requieren remedios diferentes | compartir bandeja de trabajo, no una política de resolución [G] |

## 4. Bounded contexts y entidades

### 4.1 Mapa de contextos propuesto

```mermaid
flowchart LR
  CRM[Relaciones comerciales<br/>CRM] -->|aceptación + snapshot| OMS[Pedidos y compromiso<br/>OMS]
  OMS -->|demanda liberada| WMS[Cumplimiento físico<br/>WMS]
  WMS -->|cantidades y hechos| OMS
  OMS -->|referencia comercial| ERP[Finanzas operativas<br/>ERP]
  WMS -->|recepción / despacho / diferencias| ERP
  ERP -->|factura, saldo, crédito| OMS
  ERP -->|resumen autorizado| CRM
  X[Identidad + auditoría + integración] -.-> CRM
  X -.-> OMS
  X -.-> WMS
  X -.-> ERP
```

| Bounded context | Entidades propias | Entidades solo referenciadas | Invariantes principales |
|---|---|---|---|
| Relaciones comerciales | cuenta, persona, relación, lead, oportunidad, actividad, consentimiento | pedido, factura, saldo | una actividad no prueba venta; historial conserva autoría |
| Pedidos comerciales | pedido, línea, snapshot, hold, cambio, demanda, entrega lógica, devolución comercial | cuenta, producto, stock, factura, POD | cambio/cancelación respeta etapa; parcialidad por línea |
| Inventario físico/WMS | almacén, ubicación, saldo, lote/serie, tarea, recepción, pick, bulto, conteo, ajuste | producto, pedido liberado, transporte, costo | solo confirmación válida cambia hechos físicos; no doble asignación |
| Finanzas operativas | caja/sesión, movimiento monetario, factura, obligación, pago, aplicación, extracto, conciliación, asiento | cliente/proveedor, pedido, recepción | no sobreaplicar; correcciones auditables; debe/haber donde aplique |
| Identidad y referencias | empresa, sede, identificador externo, relación de referencia | detalles de CRM/OMS/WMS/ERP | estabilidad, versionado y ownership explícito [P] |
| Integración y auditoría | mensaje, correlación, reintento, entrega, auditoría | hechos de negocio | idempotencia y evidencia de aceptación/rechazo |

**Decisión [G] de modelado:** `Empresa`, `Sede`, `Persona/Organización`, `Producto/UOM`, `Usuario`, `DocumentoRef` y `Evidence/Audit` son buenos contratos compartidos; no deben convertirse en un “mega-agregado maestro” que imponga las reglas de CRM, logística y finanzas.

### 4.2 Transacciones y estados

```mermaid
sequenceDiagram
  participant C as CRM
  participant O as OMS
  participant W as WMS
  participant E as ERP
  C->>O: aceptación + snapshot de cuenta/condiciones
  O->>O: validar / hold / prometer / liberar
  O->>W: demanda por línea
  W-->>O: pick/pack/dispatch confirmado o faltante
  O->>E: referencia para facturar según política
  E-->>O: factura / saldo / pago (referencia)
  W-->>E: recepción o despacho con cantidades
  O-->>C: estado de pedido y próxima acción
```

Cada flecha debe ser un contrato de hechos, no una transacción distribuida que pretenda confirmar cuatro contextos atómicamente [G/P]. La consistencia esperable es local e inmediata dentro del contexto y eventual entre contextos; si falla un mensaje, el estado de integración queda visible y reintentable [G].

**Ciclos separados recomendados:**

- CRM: prospecto, oportunidad y actividad.
- OMS: captura → validación → aceptado/bloqueado → cumplimiento parcial/completo → remanente cerrado/cancelado.
- WMS: tarea creada → liberada → ejecutada → confirmada; recepción, outbound, conteo y disponibilidad con ciclos propios.
- ERP: factura/obligación, pago/aplicación, sesión de caja y conciliación con ciclos propios.

Una vista “pedido completado” puede combinar `cumplimiento`, `facturación`, `cobro`, `devolución` e `integración`, pero no debe reemplazar esos ejes [G]. Los estados `Draft`, `Paid`, `Closed`, `Cancelled`, las etapas `Qualify/Develop/...` y nombres similares observados en proveedores son [V], no un estándar HOLAMIGO.

## 5. Validaciones y excepciones

### 5.1 Validaciones compartibles

1. Referencia a empresa, actor, origen y correlación válida [G].
2. Identificadores externos y deduplicación antes de crear hechos [G/P].
3. Cantidad, unidad, moneda y precisión explícitas cuando correspondan [G].
4. Transición permitida por estado local, rol y evidencia [G].
5. Prohibición de eliminar hechos confirmados; corregir por compensación [G].
6. Idempotencia y control de concurrencia para mensajes/confirmaciones [G].
7. Registro de motivo y aprobación cuando la excepción cruza umbral [G/P].

### 5.2 Validaciones que permanecen específicas

| Contexto | Regla local | Excepción típica | Remedio correcto |
|---|---|---|---|
| CRM | oportunidad requiere responsable, relación y próximo paso | duplicado o contacto sin consentimiento | revisar/fusionar autorizado, restringir contacto |
| OMS | línea no puede cambiar libremente después de liberar/pickear | falta, hold, cambio tardío | compensar, dividir, backorder, cerrar remanente o devolver |
| WMS | salida exige saldo elegible, ubicación y trazabilidad | short pick, daño, lote erróneo, conteo diferente | reasignar, cuarentena, recuento o ajuste aprobado |
| ERP | aplicación no supera saldo; factura puede quedar en hold por diferencia | precio/cantidad discrepante, pago no identificado | excepción/matching, remanente, reversa o conciliación |

No hay una validación universal “si coincide el importe/cantidad, aprobar”. La coincidencia numérica no prueba identidad, autorización, recepción, entrega ni legitimidad [G].

## 6. Matriz comparativa

| Capacidad | CRM | OMS | WMS | ERP | Reutilización recomendada |
|---|---|---|---|---|---|
| Identidad y contraparte | dueño de relación | snapshot operativo | referencia de propietario/destino | tercero de obligación | contrato de referencia; ownership local [G] |
| Catálogo/producto | interés/frecuencia | línea vendible y precio | SKU/UOM/atributos físicos | cuenta/impuesto/costo | identidad + UOM; políticas separadas [G] |
| Compromiso | oportunidad/cotización | pedido y promesa | demanda liberada | orden/obligación financiera | lineage, no mismo documento [G] |
| Reserva/asignación | no autoridad | promesa/fuente | stock elegible/tarea | presupuesto/anticipo posible | nombre común, semántica distinta [G] |
| Ejecución | actividad | cambio, cumplimiento lógico | trabajo físico | contabilización/cobro | workflow/auditoría, no reglas [G] |
| Cantidad | potencial/forecast | solicitada, comprometida, entregada | física, reservada, en tarea, disponible | facturada/pagada | precisión y unidades explícitas [G] |
| Estado | lead/oportunidad/actividad | pedido/línea/hold | tarea/recepción/outbound/conteo | factura/pago/caja/conciliación | estados locales + read model [G] |
| Excepción | duplicado, no contacto | hold, faltante, devolución | daño, short pick, diferencia | discrepancia, pago no identificado | bandeja común con tipos locales [G] |
| Evidencia | interacción/consentimiento | aceptación/POD referenciado | escaneo, operador, ubicación | comprobante, extracto, asiento | audit trail + evidencia tipada [G] |
| Integración | origen y seguimiento | orquesta sin absorber ejecución | publica hechos físicos | publica efectos financieros | gateway idempotente [G/P] |

## 7. Microapps: propuesta de composición

| Microapp candidata | Responsabilidad | Consumirá | Publicará | No debe decidir |
|---|---|---|---|---|
| Identidad y referencias | IDs, empresas, sedes, referencias | altas/cambios autorizados | snapshots/lookup | política completa de CRM/ERP |
| CRM comercial | relaciones, oportunidades, actividades | identidad, historial autorizado | aceptación, oportunidad ganada, próxima acción | pedido, stock, saldo |
| Gestor de pedidos | pedido, líneas, hold, cambios, remanentes | CRM, catálogo, políticas | demanda liberada, cambios, excepciones | confirmar pick, factura o pago |
| Bandeja WMS | tareas, recepción, picking, packing, conteos | demanda, producto, layout | hechos físicos confirmados | precio, promesa, crédito |
| Caja/pagos | sesiones, movimientos, pagos, aplicación | referencias ERP/OMS/banco | pago registrado, diferencia, conciliación | stock o recepción |
| Excepciones y aprobaciones | casos, responsables, decisiones, evidencia | eventos de todos | resolución autorizada | reemplazar la invariantes del contexto |
| Integración/auditoría | mensajes, reintentos, lineage, auditoría | eventos/contratos | aceptación/rechazo y trazas | convertirse en sistema maestro |
| Read models | tableros y consultas cruzadas | hechos publicados | vistas/materializaciones | escribir de vuelta en dominios |

**Trade-off:** consolidar temprano en un único ERP reduce integración inicial, pero mezcla ciclos y hace invisible la autoridad de cada hecho. Separar todo en microservicios desde el día uno aumenta costo operativo y consistencia eventual. La opción prudente [G/P] es separar límites de dominio y contratos primero; decidir despliegue físico después de medir volumen, equipos, autonomía y necesidad de aislamiento.

## 8. Escenario de prueba transversal

Una distribuidora recibe una oportunidad de recompra. CRM registra contacto y aceptación; OMS crea 15 cajas, promete 10 para hoy y cinco mañana; WMS prepara y despacha 10, reporta short pick de cinco; ERP factura solo 10 según la política y registra un pago parcial; el cliente devuelve una caja dañada.

El modelo conserva simultáneamente: actividad CRM, snapshot de condiciones, pedido original y cambio, demanda, 10 unidades confirmadas, remanente, factura parcial, pago aplicado, devolución autorizada, recepción/inspección de retorno y evidencia. No se permite resolverlo con un único estado `completado`, un `stock` editable desde CRM ni un `pago` inferido desde la entrega [G].

## 9. Decisiones y pendientes

### Decisiones analíticas [G]

- Una microapp es una frontera de responsabilidad; no necesariamente un servicio, base de datos o repositorio independiente.
- Los documentos de negocio deben ser versionables y enlazables; los hechos confirmados se corrigen compensatoriamente.
- OMS, WMS y ERP intercambian hechos y referencias; ninguno obtiene autoridad por recibir un mensaje.
- El estado compuesto es una proyección de estados locales, nunca el agregado transaccional universal.

### Pendientes [P]

- dueño efectivo de empresa, sede, cliente/proveedor, producto y stock multiempresa;
- política colombiana de factura electrónica, notas crédito, retención, evidencia, firmas y conservación;
- reglas de crédito, anticipos, pagos reportados/verificados/conciliados y compras de servicios;
- disponibilidad, reserva, sustitución, backorder, split y cancelación tras picking/despacho;
- prueba de entrega, transportista, operación offline y orden eventual de eventos;
- cardinalidad persona–cuenta, consentimiento, no-contactar, retención y acceso por equipo;
- versión/edición/licencia efectiva de los proveedores comparados.

## 10. Fuentes

La lista consolidada está en [`06-SOURCES.md`](06-SOURCES.md). Las fuentes son evidencia de capacidades de proveedor [V] o taxonomías [T], no especificaciones de HOLAMIGO.
