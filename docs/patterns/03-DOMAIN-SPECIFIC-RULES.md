# HOLAMIGO CORE · Fase 2 · 03 — Reglas específicas de dominio

**Corte de investigación:** 2026-11-03.  
**Alcance:** diferencias semánticas, invariantes y límites DDD entre ERP, WMS, OMS y CRM.  
**No es:** implementación, diseño de Laravel, catálogo contable colombiano, contrato de integración ni certificación.

## 1. Cómo leer este documento

Fase 1 ya documentó los procesos y capacidades de cada contexto. Este documento **no repite** esos flujos: los convierte en reglas de separación y en decisiones de modelado. La base es `docs/research/01-ERP.md`–`06-SOURCES.md`, especialmente:

- [ERP](../research/01-ERP.md): pedido, recepción, factura, pago, caja y conciliación son hechos distintos; véanse §§D, G, H y J.
- [WMS](../research/02-WMS.md): solo una confirmación física válida altera el inventario operativo; véanse §§4, 8, 9 y 10.
- [OMS](../research/03-OMS.md): pedido, línea, cumplimiento, facturación y devolución tienen ciclos separados; véanse §§D, F, I y J.
- [CRM](../research/04-CRM.md): persona, organización, relación, oportunidad, actividad y cliente transaccional no son sinónimos; véanse §§D, F, H y J.
- [Análisis comparativo](../research/05-COMPARATIVE-ANALYSIS.md): mapa de contextos, patrones transversales y escenario de prueba en §§2–8.
- [Fuentes consolidadas](../research/06-SOURCES.md): los IDs Fxx, Mxx, Oxx, Sxx y Axx son referencias locales a fuentes primarias de proveedor o taxonomías.

### 1.1 Clasificación obligatoria

Las letras responden a **qué tipo de hallazgo es**; las etiquetas responden a **qué autoridad tiene**. Son dimensiones distintas.

| Marca | Significado | Regla de lectura |
|---|---|---|
| **A — infraestructura universal** | Capacidad técnica u organizativa transversal: identidad, correlación, auditoría, idempotencia, autorización, tiempo y unidades. | Se puede compartir como plataforma o contrato, pero no debe decidir reglas de negocio de otro contexto. |
| **B — capacidad empresarial reutilizable** | Capacidad de trabajo que sirve a más de un dominio: excepciones, aprobaciones, lineage, tareas, reportes o calidad. | Reutilizar el mecanismo; cada contexto conserva su política y sus invariantes. |
| **C — regla específica de dominio** | Significado o invariante que pertenece a ERP, WMS, OMS o CRM. | No convertirla en regla genérica sólo porque el nombre se repite. |
| **D — configuración de empresa** | Política que cambia por empresa, sede, producto, canal, umbral, contrato o jurisdicción. | Parametrizar y versionar; nunca presentarla como estándar universal. |
| **E — integración externa** | Hecho, identificador o contrato cuyo dueño está fuera del contexto: banco, fiscalidad, transporte, GS1, proveedor o canal. | Consumir evidencia y conservar referencia; no inventar confirmaciones. |

Etiquetas de autoridad:

- **[STD oficial]** estándar o especificación publicada por su organismo titular. No implica obligatoriedad legal ni que HOLAMIGO deba certificarse.
- **[TAX oficial]** marco o taxonomía oficial; ayuda a clasificar procesos, no define entidades ni reglas transaccionales.
- **[PROV]** práctica o capacidad de un proveedor. Es evidencia comparativa, nunca un estándar de HOLAMIGO.
- **[ARCH]** patrón arquitectónico o de modelado. Es una decisión de diseño, no una norma externa.
- **[P]** pendiente: requiere decisión de empresa, jurisdicción, versión, contrato, prueba o entrevista.

> **Regla de honestidad:** una página de ERPNext, Dynamics 365, Oracle o SAP puede demostrar cómo ese producto resuelve un caso; no puede convertir sus nombres de estado, tablas, roles o pantallas en estándar oficial. Del mismo modo, BPMN define una notación, no una política de devolución; GS1 define identificación/intercambio, no qué stock puede venderse; e IFRS no reemplaza la normativa contable y fiscal aplicable a HOLAMIGO.

## 2. Estándares y patrones verificados

### 2.1 Matriz de aplicabilidad

| Referencia verificada | Versión/estado al corte | Naturaleza | Aplicación HOLAMIGO | Clasificación |
|---|---|---|---|---|
| [APQC PCF](https://www.apqc.org/process-frameworks) y [FAQ](https://www.apqc.org/process-frameworks/pcf-faqs) | PCF versión 8.0, según APQC | [TAX oficial], no estándar técnico ni modelo de datos | Nombrar procesos, comparar alcance y ordenar capacidades; no generar agregados, tablas ni estados desde sus códigos. | **B**, [TAX oficial] |
| [GS1 General Specifications](https://ref.gs1.org/standards/genspecs/) | 26.0.0; última modificación 27-01-2026 | [STD oficial] de claves, atributos y portadores GS1 | GTIN para ítems, GLN para partes/ubicaciones, SSCC para unidades logísticas, sujeto a asignación y uso válido. | **A/E**, [STD oficial] |
| [GS1 EPCIS](https://ref.gs1.org/standards/epcis/archive) + [CBV](https://ref.gs1.org/standards/cbv/) | EPCIS 2.0.1, CBV 2.0.0 | [STD oficial] de visibilidad e intercambio de eventos | Intercambiar eventos de objetos, tiempo, lugar y proceso entre empresas; no sustituir el ledger local de WMS ni la autoridad OMS/ERP. | **E**, [STD oficial] |
| [OMG BPMN](https://www.omg.org/spec/BPMN/2.0.2) | BPMN 2.0.2, enero de 2014 | [STD oficial] de OMG para notación y semántica de procesos; ISO publicó la adopción ISO 19510:2013 asociada a BPMN 2.0.1 | Diagramar colaboración, eventos, excepciones y responsables sin convertir un diagrama en regla ejecutable automática. | **A/B**, [STD oficial] + [ARCH] |
| [ISO 9001](https://www.iso.org/standard/9001) | ISO 9001:2026, publicada 16-09-2026; reemplaza 2015 y su Amd 1:2024 | [STD oficial] de sistema de gestión de calidad; certificación voluntaria | Diseñar control de procesos, evidencia, competencia, revisión y mejora; no define el workflow de un pedido, recepción o factura. | **B/D**, [STD oficial] |
| [ISO 19011](https://www.iso.org/standard/19011) | ISO 19011:2026, publicada mayo de 2026; reemplaza 2018 | [STD oficial] de guía de auditoría; no es certificable por sí misma | Estructurar programa, criterios, evidencia, competencia y seguimiento de auditorías. | **A/B**, [STD oficial] |
| [ISO/IEC 27001](https://www.iso.org/standard/27001) | ISO/IEC 27001:2022 + Amd 1:2024 | [STD oficial] de requisitos de SGSI; no es un catálogo de código | Gobierno de riesgos, acceso, continuidad, evidencia y mejora del sistema de seguridad; el alcance y controles deben decidirse. | **A/D**, [STD oficial] |
| [NIST CSF 2.0](https://www.nist.gov/publications/nist-cybersecurity-framework-csf-20) | 2.0, publicada 26-02-2024 | Marco oficial de resultados de ciberseguridad; no prescriptivo | Crear perfil de riesgo y resultados verificables para servicios, integraciones y datos. | **A/D**, [ARCH] de adopción |
| [NIST SP 800-53](https://csrc.nist.gov/pubs/sp/800/53/r5/upd1/final) | Rev. 5, release 5.2.0 (2025) | Catálogo oficial de controles NIST; no legislación universal | Seleccionar controles de acceso, auditabilidad, integridad, cambios y terceros según riesgo; no copiar un baseline federal sin análisis. | **A/D**, [STD/guía oficial] |
| [IFRS Conceptual Framework](https://www.ifrs.org/content/dam/ifrs/publications/pdf-standards/english/2024/issued/part-a/conceptual-framework-for-financial-reporting.pdf?bypass=on), [IAS 2](https://www.ifrs.org/issued-standards/list-of-standards/ias-2-inventories/) y [IFRS 15](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-15-revenue-from-contracts-with-customers/) | Textos vigentes publicados por IFRS Foundation; aplicación depende del marco adoptado | [STD oficial] contable para quienes reportan bajo IFRS; no sustituyen norma colombiana, política contable ni asesoría | Separar existencia física, costo/valoración, obligación, transferencia de control, ingreso y cobro. | **C**, [STD oficial] / [P] jurisdicción |
| [IFRS 18](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-18-presentation-and-disclosure-in-financial-statements/) | Emitida 2024; efectiva para períodos anuales desde 01-01-2027, salvo aplicación anticipada | [STD oficial] de presentación y revelación bajo IFRS | Reservar su impacto a reporting contable; no usarlo para decidir estados operativos de OMS/WMS. | **C/D**, [STD oficial] / [P] |

**Observaciones de versión:** OMG muestra BPMN 2.0.2 como especificación formal actual, mientras su catálogo de especificaciones adoptadas por ISO lista BPMN 2.0.1/ISO 19510:2013; deben citarse con ese matiz. GS1 mantiene una tabla de repositorio que puede mostrar EPCIS 2.0.0, pero su archivo oficial identifica 2.0.1 como la última versión publicada: para un contrato externo debe fijarse la versión exacta y sus artefactos. Esto es una diferencia de publicación, no permiso para mezclar versiones.

### 2.2 Qué sí y qué no prueban

| Fuente | Sí prueba | No prueba |
|---|---|---|
| APQC | Que una taxonomía puede ordenar procesos y habilitar comparación. | Que un proceso de HOLAMIGO tenga ese flujo, responsable, entidad o KPI. |
| GS1 | Cómo identificar ítems, partes, ubicaciones, unidades logísticas y eventos bajo sus reglas. | Que un GTIN sea SKU interno, que una ubicación GLN autorice picking o que un EPCIS confirme una transacción financiera. |
| ISO 9001 | Requisitos del sistema de gestión de calidad y mejora. | Que exista certificación, que un software cumpla por sí solo o que una regla operativa sea obligatoria. |
| BPMN | Una notación y semántica para representar colaboración/proceso. | Que el diagrama sea una política legal, un workflow ejecutable o una transacción distribuida atómica. |
| IFRS | Principios de reconocimiento, medición o presentación para entidades dentro de su alcance. | Qué marco contable está obligado a usar HOLAMIGO o cuál es el tratamiento fiscal local. |
| ISO/NIST | Marcos y controles para riesgo, seguridad, evidencia y auditoría. | Un permiso concreto, retención legal, SLA o diseño técnico único. |
| ERPNext/Dynamics/Oracle/SAP | Una implementación o capacidad del producto en la versión documentada. | Un estándar universal, un requisito de negocio o una garantía de integración. |

## 3. Reglas transversales sin borrar las fronteras

Estas son las pocas reglas que pueden compartirse como **infraestructura o capacidad**, no como semántica de dominio.

| Regla | Marca | Invariante reusable | Límite |
|---|---|---|---|
| Identidad y contexto | **A** [ARCH] | Todo hecho debe tener empresa/tenant, actor o sistema origen, instante, correlación y referencia externa cuando corresponda. | No decide si la contraparte es cliente, proveedor, contacto, deudor o acreedor. |
| Intención versus hecho | **A** [ARCH] | Solicitud, reserva, tarea, promesa o aprobación no altera por sí sola un hecho físico o financiero confirmado. | Cada contexto define qué significa “confirmado”. |
| Lineage documental | **B** [ARCH] | Se puede seguir solicitud → documento → hecho → corrección, preservando el original. | El vínculo no transfiere automáticamente el efecto: una orden no se vuelve factura ni recepción. |
| Auditoría | **A/B** [STD oficial + ARCH] | Registrar actor, timestamp, acción, antes/después, motivo, evidencia, correlación y resultado; los hechos confirmados no se borran silenciosamente. | Retención, firma, valor probatorio y datos personales son **D/E/P**. |
| Idempotencia | **A/E** [ARCH] | Repetir un mensaje o comando con la misma clave no duplica un hecho confirmado. | La clave, ventana y resolución de conflicto dependen del canal y del contexto. |
| Concurrencia | **A** [ARCH] | Una confirmación revalida versión, cantidad y autorización antes de aplicar efectos. | No hay una política universal para reservas o sobreventa. |
| Segregación de funciones | **B** [STD/guía oficial + ARCH] | Capturar, aprobar, ejecutar, revisar y auditar deben separarse cuando el riesgo lo exige. | Roles, umbrales y excepciones son **D**; ISO/NIST no nombran los cargos de HOLAMIGO. |
| Corrección compensatoria | **B** [ARCH] | Reversa, ajuste, enmienda o nueva versión conserva el hecho original y explica la corrección. | La forma exacta de corregir una factura, stock, pago o pedido es **C/D/E**. |
| Estados por dimensión | **A/B** [ARCH] | Estado de cabecera, línea, tarea, documento, pago y devolución son ejes separados; una vista compuesta es una proyección. | No compartir enums `Closed`, `Paid`, `Cancelled` o `Completed`. |
| Calidad de datos | **B** [STD oficial + ARCH] | Definir dueño, evidencia, validación, completitud, duplicados y revisión de los datos críticos. | Qué dato es obligatorio y su regla de identidad es **C/D/E**. |

## 4. Diferencias semánticas no universalizables

### 4.1 `Movimiento`: inventario no es caja

| Concepto | WMS: movimiento de inventario | ERP: movimiento monetario/financiero | Regla |
|---|---|---|---|
| Qué cambia | Cantidad y estado de una existencia por producto/UOM, ubicación, lote/serie, propietario o estado. | Fondos, saldo de caja/banco, obligación o aplicación; puede producir asiento. | El mismo signo `+/-` no permite reutilizar la operación. |
| Evidencia | Escaneo, origen/destino, operador, tarea y confirmación física. | Comprobante, medio, cuenta, contraparte, importe, moneda y, si aplica, extracto/asiento. | `StockMoved` no significa `PaymentMade`; `CashCounted` no significa `BankCleared`. |
| Intención | Reserva, asignación, pick task o putaway pendiente. | Solicitud, aprobación, programación o aplicación pendiente. | Intención no altera el ledger confirmado. |
| Invariante | No salida desde ubicación no elegible; no doble asignación; saldo físico derivado de movimientos confirmados. | No sobreaplicar; debe/haber cuando aplica; corrección por reversa/ajuste; conciliación no recrea el pago. | Cada ledger es local y tiene autoridad propia. |
| Excepción | Short pick, daño, lote incorrecto, cuarentena, diferencia de conteo. | Pago no identificado, diferencia de caja, discrepancia de factura, periodo cerrado, reverso. | Una bandeja común puede transportar el caso; no una solución común. |

**Regla de diseño:** compartir `DocumentRef`, `CorrelationId`, `Actor`, `Evidence` y `ExternalId` es razonable (**A/B**). Compartir una entidad `Movimiento` con un enum de tipos para stock, efectivo, pago, devolución y traslado **no** es razonable (**C**): oculta invariantes y permite que una integración aplique efectos equivocados.

### 4.2 Cliente CRM no es tercero contable

| Semántica | CRM | ERP/finanzas | OMS |
|---|---|---|---|
| Identidad | Persona, organización/cuenta, relación, contacto, consentimiento, historial. | Tercero que puede ser deudor, acreedor, proveedor, cliente facturable o sujeto de una cuenta. | Referencia y snapshot de la parte y condiciones que regían el pedido. |
| Hecho | Actividad, calificación u oportunidad. | Obligación, factura, pago, aplicación, crédito o saldo. | Pedido, línea, promesa, dirección y condición comercial aceptada. |
| Autoridad | Relación comercial y trabajo de seguimiento. | Reconocimiento contable y saldo financiero. | Compromiso comercial y progreso de cumplimiento. |
| No significa | Una oportunidad ganada no es venta cobrada. | Un tercero creado no implica relación CRM activa ni consentimiento de contacto. | Un cliente del pedido no implica que el CRM pueda cambiar un documento fiscal. |

**Invariante:** el CRM puede publicar una aceptación o referencia; OMS crea el pedido según sus reglas; ERP crea la obligación y factura según su política. Un cambio de teléfono o cargo en CRM no reescribe un pedido ni una factura ya emitida. La identidad compartida debe ser una referencia estable o snapshot versionado, no un mega-agregado con todas las reglas (**A/B + C**).

### 4.3 Pedido no es factura

| Documento | Qué representa | Qué puede disparar | Qué no prueba |
|---|---|---|---|
| Cotización/orden comercial | Oferta o compromiso acordado, sujeto a validación y condiciones. | Demanda OMS, revisión de crédito, promesa o solicitud de cumplimiento. | Entrega, reconocimiento de ingreso, obligación contable, pago o stock físico. |
| Pedido OMS | Compromiso comercial con líneas, cantidades, precio/condiciones y remanentes. | Liberación de demanda a WMS y referencia a facturación. | Que se haya preparado, despachado, facturado o cobrado. |
| Recepción/pick/dispatch WMS | Hecho físico y trazable sobre cantidades/ubicaciones/unidades logísticas. | Actualización del saldo operativo y evento a OMS/ERP. | Aceptación comercial automática, factura, pago o ingreso contable sin política. |
| Factura ERP | Documento financiero/fiscal y, al contabilizar, obligación o ingreso según política. | Cuenta por cobrar/pagar, impuestos, saldos y workflow de pago. | Recepción física, entrega, conciliación bancaria o pago realizado. |
| Pago ERP/banco | Registro de fondos y aplicación a una obligación; confirmación depende del canal. | Reducción de saldo y conciliación posterior. | Que la mercancía se haya entregado o que una captura de transferencia sea confirmación bancaria. |

**Regla de separación:** una relación documental puede ser `pedido → líneas cumplidas → factura`, pero no convierte el pedido en factura ni obliga a facturar todos los pedidos de la misma manera. IFRS 15 puede ser relevante para la política de reconocimiento de ingresos; la decisión concreta y el régimen fiscal quedan **D/E/P**.

### 4.4 Otros términos engañosamente comunes

| Término | Significados que deben quedar separados |
|---|---|
| `Producto` | Interés CRM; ítem vendible OMS; SKU/UOM/lote/serie físico WMS; cuenta/costo/impuesto ERP. |
| `Reserva` | Promesa/fuente OMS; stock elegible apartado WMS; anticipo o compromiso presupuestario ERP. |
| `Entrega` | Despacho físico WMS; recepción del cliente/TMS; cumplimiento comercial OMS; condición que puede afectar facturación ERP. |
| `Cierre` | Oportunidad CRM; remanente OMS; tarea o conteo WMS; sesión/periodo/conciliación ERP. |
| `Aprobación` | Liberar hold OMS; aprobar diferencia WMS; aprobar egreso o factura ERP; autorizar fusión o contacto CRM. |
| `Excepción` | Duplicado/no-contactar CRM; hold/faltante OMS; daño/short pick WMS; discrepancia/pago no identificado ERP. |
| `Estado` | Estado local de un agregado, no una verdad universal de la empresa. |

## 5. Invariantes por dominio

### 5.1 CRM — relaciones y trabajo comercial

**Clasificación:** **C**, con datos compartidos **A** y políticas **D/E**. **Autoridad:** relación, identidad comercial contextual, oportunidad y actividad; no stock, pedido firme, saldo ni pago.

1. `Persona`, `Organización/Cuenta`, `Relación persona–cuenta` y `Cliente transaccional` son conceptos diferentes; la cardinalidad persona–cuenta requiere decisión de empresa.
2. Una actividad registrada prueba una interacción o acción registrada, no aceptación de oferta, pedido ni pago.
3. Lead calificado y oportunidad ganada conservan el resultado comercial; no crean automáticamente pedido, factura ni crédito.
4. Una oportunidad debe conservar responsable, relación, etapa y próxima acción; importe, probabilidad y fecha dependen de la política **D**.
5. Fusionar duplicados exige revisión y autorización; no se reescribe la autoría histórica ni documentos externos.
6. Una cotización enviada debe conservar versión; un cambio posterior crea revisión o enmienda trazable.
7. Consentimiento, `No contactar`, retención, supresión y acceso por equipo son **D/E/P**; la interfaz CRM no puede presumir autorización legal.

### 5.2 OMS — pedido y compromiso comercial

**Clasificación:** **C**. **Autoridad:** pedido, línea, condición aceptada, hold, cambio, remanente y devolución comercial; no existencia física ni libro financiero.

1. El pedido es un agregado comercial candidato; la línea puede cumplirse, enviarse, devolverse y facturarse parcialmente.
2. Capturar, validar, aceptar, prometer y liberar son fases diferentes; liberar demanda no significa despachar.
3. Un hold tiene motivo, alcance, responsable y liberación auditable; `On hold` no debe ser un estado genérico sin causal.
4. Después de liberar o iniciar preparación, los cambios deben respetar restricciones; si ya hubo despacho, la cancelación se resuelve por retorno, compensación o ajuste, no por edición silenciosa.
5. Faltante WMS es evidencia operativa; no autoriza por sí mismo sustitución, compra, devolución o cancelación comercial.
6. El estado de pedido se deriva de líneas y ejes locales; no usa `completado` para inferir facturación, cobro o entrega.
7. Una devolución comercial requiere elegibilidad y autorización; recepción física, inspección, disposición y crédito son pasos de otros contextos.
8. Una prueba de entrega recibida de transporte no sustituye la confirmación WMS de salida ni la factura ERP.

### 5.3 WMS — inventario físico y trabajo de almacén

**Clasificación:** **C**. **Autoridad:** saldo operativo por ubicación/atributos, tareas y confirmaciones físicas; no precio, promesa, factura, costo contable ni crédito.

1. El saldo físico deriva de movimientos confirmados; tarea abierta, reserva o asignación no cambia el saldo confirmado.
2. Recibido no equivale a almacenado; almacenado no equivale automáticamente a disponible para promesa. Recepción, inspección, cuarentena y putaway son estados distintos.
3. No se confirma salida desde ubicación sin saldo suficiente y elegible, considerando bloqueo, lote, serie, vencimiento y política.
4. Cantidad física, reservada, en tarea, disponible, bloqueada y en cuarentena son dimensiones distintas.
5. Cada movimiento debe poder explicar origen, destino cuando aplica, producto/UOM, cantidad, lote/serie, operador, dispositivo, timestamp y documento fuente.
6. Conteo es evidencia: contar → revisar diferencia → aprobar/rechazar → ajustar. No se edita el saldo directamente.
7. Pick list o tarea creada no equivale a picking confirmado; packing cerrado no se modifica silenciosamente.
8. Confirmaciones son idempotentes y respetan concurrencia; sobre-entrega, short pick, daño, sustitución y lote incorrecto son excepciones tipadas.
9. FIFO/FEFO, tolerancias, directivas, olas, prioridades, ubicaciones alternativas y umbrales son **D**.
10. Un evento WMS puede informar `PickConfirmed`, `PackClosed` o `DispatchConfirmed`; no debe fabricar una factura, pago ni aceptación del cliente.

### 5.4 ERP — finanzas operativas y obligaciones

**Clasificación:** **C**, con marco contable y fiscal **D/E/P**. **Autoridad:** factura/obligación, pago/aplicación, caja, conciliación y asiento según alcance; no recepción física.

1. Orden, recepción, factura, pago y conciliación son hechos separados. Matching 2/3 vías, tolerancias y holds son controles de proceso; su uso depende de bienes, servicios y política.
2. Una factura puede reconocer obligación según la política de contabilización; no prueba pago ni recepción.
3. Un pago registra fondos y puede aplicarse total o parcialmente a varias obligaciones; no se crea un segundo pago por cada aplicación.
4. Conciliación de pago y conciliación bancaria son operaciones diferentes: una asigna un pago existente a obligaciones; la otra coteja registros internos con extracto.
5. El arqueo compara esperado contra declarado por sesión y medio; no equivale a conciliación bancaria ni a cierre contable.
6. Un asiento contable debe equilibrar débito/crédito donde aplique; no toda operación de caja es un asiento manual ni toda microapp necesita ser libro mayor.
7. Un periodo, factura o pago contabilizado se corrige mediante mecanismo controlado; no por borrado informal.
8. Inventario físico y valoración/costo son dimensiones relacionadas pero no idénticas: WMS informa hechos físicos; ERP aplica política contable y de costos.
9. IAS 2/IFRS 15/IFRS 18 sólo son aplicables si el marco de reporte de la entidad los exige o adopta; Colombia, impuestos, factura electrónica, retenciones, firma y conservación permanecen **E/P** hasta validación local.

## 6. Límites DDD y contratos entre contextos

### 6.1 Contextos candidatos

| Bounded context | Modelo propio | Publica | Consume | No debe apropiarse de |
|---|---|---|---|---|
| **Relaciones comerciales (CRM)** | Persona, organización, relación, lead, oportunidad, actividad, consentimiento | aceptación comercial, oportunidad ganada, actividad, próxima acción | identidad, referencias de pedido/factura y estados autorizados | stock, despacho, saldo o factura |
| **Pedidos comerciales (OMS)** | Pedido, línea, snapshot, hold, cambio, demanda, remanente, devolución comercial | demanda liberada, cambio aceptado, excepción, estado compuesto | CRM aceptado, catálogo, disponibilidad y hechos WMS/ERP | saldo físico, asiento, pago o prueba no confirmada |
| **Inventario físico y trabajo (WMS)** | almacén, ubicación, saldo, lote/serie, tarea, recepción, pick, bulto, conteo, ajuste | receipt/putaway/move/pick/pack/dispatch confirmados, diferencias | demanda liberada, producto/UOM, layout, políticas y eventos externos | precio, promesa, crédito, factura o relación comercial |
| **Finanzas operativas (ERP)** | sesión/caja, movimiento monetario, factura, obligación, pago, aplicación, extracto, conciliación, asiento | factura, saldo, pago registrado, conciliación, crédito autorizado | referencias OMS/WMS, contraparte, banco y política contable | prueba física de recepción, intención comercial o contacto |
| **Identidad y referencias** | empresa, sede, persona/organización de referencia, producto/UOM, IDs externos | IDs, snapshots y resolución de referencias | altas/cambios autorizados de cada contexto | políticas completas de CRM, WMS, OMS o ERP |
| **Integración y auditoría** | mensaje, correlación, retry, DLQ, evidencia de aceptación/rechazo, audit record | estado de integración y trazas | hechos y contratos publicados | convertirse en sistema maestro o aprobar hechos |

La existencia de una microapp no obliga a desplegar un microservicio ni una base de datos separada. El límite DDD se justifica por lenguaje, autoridad e invariantes; la forma física se decide después (**[ARCH]**, reutilizado de [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §7).

### 6.2 Contratos de hechos

Los contratos deben transportar **hechos confirmados y referencias**, no comandos ambiguos:

```text
CRM -> OMS: CommercialAcceptance { accountRef, contactRef, conditionsSnapshot, evidenceRef }
OMS -> WMS: FulfillmentDemandReleased { orderRef, lineRefs, quantities, sourcePolicy }
WMS -> OMS: Pick/Pack/DispatchConfirmed { sourceRef, lineRefs, quantities, evidenceRef }
WMS -> ERP: Receipt/DispatchPhysicalFact { sourceRef, quantities, locationOrUnitRef }
OMS -> ERP: BillingReference { orderRef, fulfilledLineRefs, billingPolicyRef }
ERP -> OMS/CRM: InvoiceOrBalanceReference { documentRef, status, amount, currency }
External -> WMS/OMS/ERP: ExternalEvent { provider, externalId, version, occurredAt, receivedAt }
```

Los nombres son contratos conceptuales de HOLAMIGO, no APIs de proveedores. Cada consumidor debe poder decir `accepted`, `rejected`, `pending` o `duplicate`, con correlación y reintento. La consistencia es local e inmediata dentro del contexto y normalmente eventual entre contextos; no se debe fingir una transacción ACID que confirme CRM + OMS + WMS + ERP a la vez.

### 6.3 Capacidades reutilizables con límites

| Capacidad | Marca | Reutilizar | No reutilizar |
|---|---|---|---|
| Inbox/gateway | **A/E** [ARCH] | deduplicación, reintentos, DLQ, trazas, versionado de contrato | decisión de stock, pedido, pago o aprobación de negocio |
| Workflow de aprobaciones | **B** [ARCH] | solicitud, responsable, decisión, motivo, evidencia, vencimiento | regla de que una diferencia, devolución o hold sea aprobable |
| Audit trail | **A/B** [STD oficial + ARCH] | actor, antes/después, causa, correlación, consulta | valor legal, retención, firma o autorización implícita |
| Document lineage | **B** [ARCH] | navegación de referencias y versiones | mezclar efectos de documentos distintos |
| Read models | **B** [ARCH] | vista compuesta de pedido/preparación/entrega/factura/saldo | escritura de vuelta en agregados fuente |
| Tareas operativas | **B** [ARCH] | asignación, prioridad, vencimiento, escalamiento | un mismo SLA o estado para actividad CRM, tarea WMS y compensación OMS |
| Calidad de procesos | **B/D** [STD oficial + ARCH] | indicadores, hallazgos, acciones correctivas, revisión | hacer de APQC o ISO 9001 un modelo transaccional |

## 7. Reglas por clasificación A–E

### A — infraestructura universal

1. IDs estables y referencias explícitas; no usar nombres visibles como identidad.
2. Correlación, idempotencia, control de concurrencia y estado de integración.
3. Registro de auditoría con reloj, actor, origen, motivo y resultado; protegerlo contra modificación no autorizada.
4. Autenticación, autorización por operación, segregación de funciones y revisión de privilegios.
5. Cantidad/UOM, moneda/precisión, zona horaria y timestamp explícitos.
6. Versionado de documentos y contratos; no sobrescribir hechos confirmados.
7. Clasificación de datos, minimización, cifrado, backup, recuperación y gestión de incidentes según el perfil de riesgo.

Esto es infraestructura: **no** dice quién puede liberar un pedido, cuánto se tolera, cuándo se factura o qué lote se recoge.

### B — capacidad empresarial reutilizable

1. Gestión de excepciones como trabajo tipado, con dueño, severidad, SLA, evidencia, resolución y re-apertura.
2. Aprobaciones separadas de captura y ejecución, con política inyectada por contexto.
3. Lineage y consulta transversal de referencias, sin replicar el libro mayor ni el saldo físico.
4. Read models materializados, explícitamente de solo lectura frente a los agregados fuente.
5. Programa de auditoría y mejora: criterio, muestra, hallazgo, acción, responsable y seguimiento.
6. Métricas de proceso con definición, fórmula, ventana, fuente, versión y responsable; no copiar el dashboard del proveedor.
7. Taxonomía APQC para nombrar capacidades y procesos; no usarla para derivar estados o tablas.

### C — reglas específicas de dominio

Son las invariantes de §5. Como prueba de frontera:

- **CRM:** una actividad no prueba venta; una oportunidad ganada no prueba cobro.
- **OMS:** un pedido puede quedar parcialmente cumplido y financieramente abierto; una cancelación tardía requiere compensación.
- **WMS:** sólo la confirmación física válida modifica el saldo; una reserva no es stock.
- **ERP:** una factura no es pago; aplicación y conciliación bancaria no son el mismo hecho.

### D — configuración de empresa

Queda explícitamente parametrizable y versionable:

- empresas, sedes, propietarios, calendarios, zonas horarias y monedas;
- tolerancias de recepción, matching, sobre-entrega, short pick, diferencias y aprobación;
- FIFO/FEFO, cuarentena, ubicaciones alternativas, políticas de reserva y backorder;
- orden de facturación frente a entrega, compras de servicio, anticipos, crédito y periodos;
- roles, segregación, límites monetarios, motivos de hold, SLA y escalamiento;
- reglas de consentimiento, no-contactar, retención, exportación, fusión y acceso CRM;
- alcance de calidad, auditoría, seguridad, continuidad, clasificación de datos y evidencias;
- elección de marco contable, política de costos, impuestos y documentos fiscales.

Una configuración puede ser obligatoria para una empresa y completamente incorrecta para otra. No se debe “normalizar” por haberla visto en ERPNext, Dynamics, Oracle, SAP o en un cliente.

### E — integración externa

1. **GS1:** usar GTIN/GLN/SSCC/EPCIS sólo cuando el socio y el caso de uso lo requieran; conservar el identificador externo y el mapeo interno. Un SSCC identifica una unidad logística; no confirma por sí mismo que el pedido fue facturado.
2. **Bancos/pagos:** estado reportado, confirmado, aplicado y conciliado son estados distintos; el extracto puede llegar después y puede contener comisiones o movimientos no identificados.
3. **Fiscalidad:** factura electrónica, notas, retenciones, firma, numeración y conservación deben validarse para Colombia y el proveedor autorizado; no derivarlos de IFRS ni de un ERP.
4. **Transporte:** guía, evento de ruta y prueba de entrega son evidencia del operador; no sustituyen `DispatchConfirmed` de WMS ni la aceptación comercial de OMS.
5. **Proveedores ERP/CRM/WMS:** adaptar un anticorruption layer o mapeo de contrato; no filtrar sus enums a los dominios internos.
6. **APIs y eventos:** persistir proveedor, `externalId`, versión, `occurredAt`, `receivedAt`, payload/evidencia permitida y decisión de aceptación; soportar duplicado, rechazo y reintento.

## 8. Patrones que se rechazan

| Atajo | Por qué es incorrecto | Alternativa |
|---|---|---|
| Un agregado `Customer` universal | CRM, OMS y ERP necesitan identidad, snapshot y obligaciones distintas. | Referencias estables + snapshots por contexto + ownership explícito. |
| Un agregado `Movement` universal | Stock, caja, pago e interacción tienen efectos e invariantes incompatibles. | Ledgers y objetos de movimiento locales; contratos de hechos. |
| `Order.status = completed` como verdad global | Oculta parcialidad, facturación, cobro, devolución e integración. | Estados por dimensión + read model compuesto. |
| `Invoice` al crear pedido | Confunde compromiso con obligación y puede romper política de entrega/fiscalidad. | Billing reference + factura ERP independiente. |
| `Payment` al confirmar entrega | Confunde prueba física/comercial con movimiento bancario. | Pago y conciliación como hechos ERP/banco separados. |
| `PickList` implica despacho | Una tarea creada o asignada no es una confirmación física. | `PickConfirmed`/`DispatchConfirmed` con evidencia. |
| Usar GTIN como SKU interno obligatorio | GS1 identifica en su sistema; la empresa puede tener SKU, UOM y presentaciones propias. | Mapeo `ExternalTradeItemId ↔ ProductRef/UOM` versionado. |
| Convertir BPMN en workflow universal | La notación no determina política, permisos ni transacción distribuida. | BPMN para comunicar; reglas ejecutables en el contexto dueño. |
| Copiar `Draft/Paid/Closed/Cancelled` de un proveedor | Son estados particulares de una implementación. | Glosario y transiciones HOLAMIGO por agregado. |
| Llamar “cumplimiento” a cualquier auditoría o ISO | Norma, guía y práctica comercial no son equivalentes. | Etiquetar [STD oficial], [TAX], [PROV], [ARCH] o [P]. |

## 9. Escenarios de prueba del modelo

### Escenario 1 — recepción, discrepancia, pago y caja

Se ordenan 10 unidades, llegan 8, una está dañada, el proveedor factura 10, se paga un anticipo y se retira efectivo para transporte.

**Debe conservarse:**

- ERP compra: 10 comprometidas, factura por 10, discrepancia y anticipo aplicado según política.
- WMS: 8 recibidas, 1 en cuarentena/rechazada, 7 disponibles sólo si la política lo permite.
- Caja: retiro independiente con responsable y evidencia; no convertirlo en recepción ni pago.
- Auditoría: vínculos entre orden, recepción, factura, pago, retiro y resolución.

**No válido:** un solo `completado`, un ajuste directo de stock o asumir que la factura prueba recepción.

### Escenario 2 — cliente, pedido parcial y factura parcial

CRM registra una oportunidad de recompra y la aceptación del comprador. OMS crea 15 cajas: promete 10 hoy y 5 mañana. WMS despacha 10 y reporta short pick. ERP factura 10 y recibe pago parcial. Luego el cliente devuelve 1 caja dañada.

**Debe conservarse:** actividad CRM, snapshot del pedido, 15 solicitadas, 10 despachadas, 5 remanentes, factura parcial, pago aplicado, devolución autorizada, recepción/inspección WMS y disposición.

**No válido:** marcar toda la orden como entregada, hacer que el CRM modifique stock, inferir pago desde despacho o acreditar la devolución antes de inspeccionarla.

### Escenario 3 — actualización de contacto después de facturar

Un comprador cambia teléfono y cargo en CRM después de que ERP emitió la factura a la razón social.

**Debe conservarse:** historial CRM actualizado con autoría; pedido/factura sin mutación silenciosa; si el cambio afecta identidad fiscal, abrir proceso de validación y corrección propio de ERP (**D/E/P**).

## 10. Pendientes antes de convertir patrones en especificación

1. Confirmar empresa legal, multiempresa, sedes, propietarios y autoridad de producto/stock.
2. Definir marco contable y fiscal colombiano: factura electrónica, notas, retenciones, firma, conservación, periodos y autoridad de contador.
3. Decidir si HOLAMIGO usará GS1 externamente y qué claves/versión/partner se requieren; no imponer EPCIS sin caso de intercambio.
4. Fijar política de recepción, disponibilidad, reserva, sustitución, backorder, split, devolución y facturación parcial.
5. Definir qué prueba distingue pago reportado, confirmado, aplicado y conciliado.
6. Definir dato CRM compartido, cardinalidad persona–cuenta, consentimiento, no-contactar, retención y acceso por equipo.
7. Determinar niveles de auditoría, retención, revisión de privilegios, recuperación, incidentes y controles seleccionados de ISO/NIST.
8. Seleccionar versión exacta de contratos externos; no mezclar BPMN/ISO, EPCIS/CBV o releases de proveedores sin fijar compatibilidad.
9. Validar escenarios con usuarios de caja, compras, recepción, picking, ventas, facturación y auditoría.

## 11. Referencias primarias y base reutilizada

### Estándares, marcos y especificaciones

- [APQC — Process Frameworks / PCF 8.0](https://www.apqc.org/process-frameworks) y [FAQ](https://www.apqc.org/process-frameworks/pcf-faqs).
- [GS1 — Standards repository](https://ref.gs1.org/standards/), [General Specifications 26.0.0](https://ref.gs1.org/standards/genspecs/), [archive](https://ref.gs1.org/standards/genspecs/archive), [EPCIS archive](https://ref.gs1.org/standards/epcis/archive), [CBV](https://ref.gs1.org/standards/cbv/), [GS1 system architecture](https://ref.gs1.org/architecture/system-architecture/).
- [OMG — BPMN 2.0.2 specification](https://www.omg.org/spec/BPMN/2.0.2), [OMG specifications catalog / ISO 19510:2013](https://www.omg.org/specifications/).
- [ISO — ISO 9001:2026](https://www.iso.org/standard/9001), [ISO 19011:2026](https://www.iso.org/standard/19011), [ISO/IEC 27001:2022](https://www.iso.org/standard/27001), [ISO/IEC 27001:2022/Amd 1:2024](https://www.iso.org/obp/ui?_escaped_fragment_=iso%3Astd%3Aiso-iec%3A27001%3Aed-3%3Av1%3Aamd%3A1%3Av1%3Aen).
- [NIST CSF 2.0](https://www.nist.gov/publications/nist-cybersecurity-framework-csf-20), [NIST SP 800-53 Rev. 5 / release 5.2.0](https://csrc.nist.gov/pubs/sp/800/53/r5/upd1/final).
- [IFRS Conceptual Framework](https://www.ifrs.org/content/dam/ifrs/publications/pdf-standards/english/2024/issued/part-a/conceptual-framework-for-financial-reporting.pdf?bypass=on), [IAS 2 Inventories](https://www.ifrs.org/issued-standards/list-of-standards/ias-2-inventories/), [IFRS 15](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-15-revenue-from-contracts-with-customers/), [IFRS 18](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-18-presentation-and-disclosure-in-financial-statements/).

### Fase 1 y fuentes de proveedor

- [01-ERP.md](../research/01-ERP.md), [02-WMS.md](../research/02-WMS.md), [03-OMS.md](../research/03-OMS.md), [04-CRM.md](../research/04-CRM.md).
- [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md), especialmente §§2.1, 3, 4, 5 y 8.
- [06-SOURCES.md](../research/06-SOURCES.md): F01–F24 (ERPNext/Frappe), M01–M23 (Microsoft Dynamics), O01–O09 (Oracle), S01–S10 (SAP) y A01–A06 (APQC/diseño). En este documento se reutilizan como **[PROV]** o **[TAX oficial]**, nunca como estándares de HOLAMIGO.

**Límite de evidencia:** las fuentes oficiales verifican la edición y el alcance publicados al corte, pero no prueban la configuración de un cliente, el cumplimiento fiscal colombiano, una certificación, una licencia, un SLA ni una integración productiva. Esas afirmaciones permanecen **[P]** hasta contar con evidencia propia.
