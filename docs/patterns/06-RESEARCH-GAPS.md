# HOLAMIGO CORE · Fase 2 · 06 — Gaps de investigación antes del diseño

**Corte de verificación:** 2026-11-03.  
**Alcance:** decisiones, evidencia y verificaciones que todavía faltan antes de convertir la Fase 1 y los documentos `docs/patterns/01–04` en especificaciones o implementación.  
**No es:** una especificación, un catálogo de funcionalidades de proveedor, una certificación de cumplimiento ni una respuesta inventada a preguntas todavía abiertas.

## 0. Cómo leer este documento

### Clasificación HOLAMIGO

- **A — Infraestructura universal:** capacidades técnicas o de control que pueden servir a varios contextos sin decidir reglas comerciales.
- **B — Capacidad empresarial:** capacidad transversal reutilizable, pero gobernada por políticas y dueños de negocio.
- **C — Regla de dominio:** invariante o decisión semántica de CRM, OMS, WMS o ERP.
- **D — Configuración empresarial:** elección de una empresa, sede, canal, periodo, umbral, rol o política.
- **E — Integración externa:** contrato, obligación o comportamiento de un tercero, autoridad, banco, proveedor o ecosistema.

### Tipo de evidencia

- **[STD OFICIAL]** norma, especificación o marco publicado por su organismo propietario.
- **[PROVEEDOR]** documentación de un producto o release; prueba una capacidad de ese proveedor, no un estándar universal.
- **[PAT ARQ]** patrón arquitectónico o decisión analítica; requiere validación contra el negocio.
- **[PENDIENTE]** no hay evidencia suficiente para cerrarlo; no se debe rellenar con una suposición.

### Prioridad

- **P0:** bloquea el diseño de autoridad, datos, cumplimiento o transacciones; debe cerrarse primero.
- **P1:** condiciona contratos, límites, seguridad o aceptación; puede investigarse en paralelo, pero no postergarse hasta implementar.
- **P2:** importante para operación, medición o evolución; no bloquea todo el diseño inicial si se explicita el límite.

## 1. Diagnóstico ejecutivo

La Fase 1 y `docs/patterns/01–04` ya separan ERP, WMS, OMS y CRM, distinguen hechos físicos, comerciales y financieros, y rechazan usar los estados de ERPNext, Dynamics 365, Oracle o SAP como estándares de HOLAMIGO. El hueco principal no es “qué pantallas tiene un ERP”: es **qué autoridad, política, evidencia y proceso real tendrá cada empresa que use HOLAMIGO**.

Los siguientes cinco temas son bloqueadores **P0**:

1. jurisdicción colombiana, régimen tributario y política contable aplicable;
2. ownership de empresas, sedes, partes, productos/UOM, inventario y documentos;
3. procesos reales observados, incluidos casos parciales y excepciones;
4. seguridad, privacidad, segregación de funciones, auditoría y conservación;
5. contratos externos y criterio de confirmación para DIAN, bancos, pagos, transporte y canales.

No se debe diseñar un agregado, un estado global, una integración fiscal ni una política de sincronización como si estos temas ya estuvieran resueltos.

## 2. Estado de versiones y estándares que todavía requiere cierre

La siguiente tabla registra lo **verificado** y, al lado, el gap que sigue abierto. Verificar una versión no significa haber decidido su aplicabilidad.

| Tema | Verificación oficial puntual | Gap antes del diseño | Clasificación / prioridad | Cómo cerrarlo |
|---|---|---|---|---|
| Procesos y métricas | APQC declara que la última versión de su PCF es **8.0**; su colección 8.0 incluye definiciones y medidas sugeridas ([APQC FAQ](https://www.apqc.org/process-frameworks/pcf-faqs), [colección 8.0](https://www.apqc.org/resource-library/resource-collection/pcf-version-80-process-definitions-and-key-measures-collection)). | Falta elegir versión licenciada, industria, idioma, códigos usados, owners, procesos HOLAMIGO y medidas aceptadas. PCF es taxonomía; no es modelo de datos ni workflow. | **B/D, P0** | Levantar mapa “proceso real → PCF 8.0”, conservar código/versión/licencia y aprobar owners y métricas.
| Identificación GS1 | El repositorio GS1 muestra **General Specifications 26.0.0** y **GLN Allocation Rules 3.0.2** como versiones actuales ([repositorio](https://ref.gs1.org/standards/), [Gen Specs 26.0.0](https://ref.gs1.org/standards/genspecs/26.0.0/), [GLN 3.0.2](https://ref.gs1.org/standards/gln-allocation/3.0.2/)). | Falta saber si los socios tienen GTIN/GLN/SSCC, qué claves se intercambiarán y cómo se mapearán a IDs y UOM internos. GS1 no reemplaza el maestro ni la identidad interna. | **A/E/D, P1** | Inventariar claves por socio y decidir adopción por caso de intercambio; documentar mapeos, vigencia y steward.
| EPCIS/CBV | El landing del repositorio lista EPCIS **2.0.0** y CBV **2.0.0**; la página oficial de artefactos se titula **EPCIS/CBV 2.0.1** aunque especifica CBV 2.0.0 ([landing](https://ref.gs1.org/standards/), [artefactos](https://ref.gs1.org/standards/epcis/artefacts)). | Hay una divergencia de etiquetado/versionado oficial que impide fijar un contrato de eventos de visibilidad sin una decisión explícita. | **E, P0** | Confirmar con GS1 o con el socio receptor qué release/artefactos acepta; congelar la referencia exacta y no llamar “actual” a 2.0.1 sin esa resolución.
| BPMN | OMG publica **BPMN 2.0.2** como versión formal ([especificación](https://www.omg.org/spec/BPMN/2.0.2/)); el catálogo OMG identifica la adopción ISO como **BPMN 2.0.1 / ISO 19510:2013** ([catálogo](https://www.omg.org/specifications/)). | Falta una convención HOLAMIGO para pools, mensajes, eventos, errores, compensación, roles, versionado y nivel de detalle. BPMN no decide permisos ni transacciones distribuidas. | **A/B, P1** | Aprobar una guía local y versionar los diagramas junto con sus escenarios y dueños; conservar separadas las etiquetas OMG e ISO.
| Gestión de calidad | ISO publica **ISO 9001:2026**, edición vigente, que reemplaza 2015; ISO publica **ISO 19011:2026**, edición 4 ([ISO 9001](https://www.iso.org/standard/9001), [ISO 19011](https://www.iso.org/standard/19011)). | Falta decidir si HOLAMIGO sólo toma controles de proceso o si alguna empresa busca certificación/alineación, con alcance, criterios y evidencia. No se debe afirmar conformidad por dibujar procesos. | **B/D, P1** | Definir alcance empresarial, objetivos de calidad, programa de auditoría, responsables, criterios, evidencia y transición requerida.
| Seguridad de la información | ISO mantiene **ISO/IEC 27001:2022** con Amd 1:2024 y **ISO/IEC 27002:2022** ([27001](https://www.iso.org/standard/27001), [Amd 1](https://committee.iso.org/cms/live/live/en/sites/isoorg/contents/data/standard/08/84/88435.html?browse=tc), [27002](https://www.iso.org/standard/75652.html)); NIST publica CSF 2.0 y SP 800-53 Release 5.2.0 ([CSF 2.0](https://www.nist.gov/cyberframework), [SP 800-53](https://csrc.nist.gov/News/2025/nist-releases-revision-to-sp-800-53-controls)). | Falta seleccionar baseline, alcance del ISMS, perfil de riesgo, controles aplicables, terceros y evidencia. Estos marcos no son ley colombiana ni sustituyen un análisis de amenazas. | **A/B/D/E, P0** | Hacer threat model, inventario de activos/PII, matriz de riesgos y controles, SoA o equivalente, responsables y plan de pruebas.
| Verificación de aplicación | OWASP mantiene **ASVS 5.0.0** como release estable, publicado el 30-05-2025 ([ASVS](https://asvs.owasp.org/), [downloads](https://asvs.owasp.org/downloads/)). | Falta elegir nivel, capítulos aplicables, excepciones, controles de dispositivos/offline y criterio de evidencia. ASVS no certifica la empresa ni prueba cumplimiento fiscal. | **A/B, P1** | Convertir requisitos seleccionados en una matriz versionada de aceptación y threat model; no usar “ASVS compliant” sin alcance y pruebas.
| Contabilidad internacional y transición | IFRS 18 es efectiva para periodos que comienzan el 01-01-2027; la tercera edición de IFRS para PYMES fue emitida en 2025 y también es efectiva desde 01-01-2027, con adopción anticipada permitida ([IFRS 18](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-18-presentation-and-disclosure-in-financial-statements/), [IFRS for SMEs](https://www.ifrs.org/issued-standards/ifrs-for-smes/)). | Falta saber si cada entidad aplica NIIF plenas, NIIF para PYMES, Grupo 3 u otra base local, y qué fecha de transición corresponde. IFRS no decide la adopción colombiana ni el plan de cuentas. | **C/D, P0** | Obtener clasificación legal de cada entidad, política del contador, marco adoptado, fecha de transición y matriz de impacto sobre ingresos, inventario, instrumentos y presentación.
| Contratos HTTP/API | RFC 9110 define `ETag`/`If-Match` para precondiciones y prevención de *lost update*, pero no define resolución de conflictos de negocio ([RFC 9110 §13](https://www.rfc-editor.org/rfc/rfc9110.html)); OpenAPI publica 3.1.2 como patch de la rama 3.1 ([OAS 3.1.2](https://spec.openapis.org/oas/v3.1)); JSON Schema declara 2020-12 como versión actual ([JSON Schema](https://json-schema.org/specification)). | Falta elegir dialecto de contratos, compatibilidad, errores, idempotencia, correlación, versionado, seguridad y ownership por mensaje. | **A/E, P1** | Fijar un perfil HOLAMIGO de contratos, schemas, versionado y compatibilidad; probar duplicados, reordenamiento, timeout y rechazo con el dueño de cada hecho.

### 2.1 Releases de proveedores: evidencia útil, decisión aún abierta

Los documentos de Fase 1 son evidencia de capacidades de producto. Al corte, las páginas oficiales muestran releases que no deben mezclarse:

- ERPNext documenta comportamientos específicos de **v16** en su documentación actual; la Fase 1 también conserva URLs **v14**. Falta fijar versión exacta, branch, soporte, licencia, módulos contratados y si CRM se mantiene en la edición evaluada ([documentación de serial/batch](https://docs.frappe.io/erpnext/serial-and-batch), [referencia de `bench version`](https://docs.frappe.io/framework/user/en/bench/reference/bench-version)).
- Microsoft informa que los release plans de Dynamics 365 se retiran como mecanismo de roadmap desde septiembre de 2026 y remite al roadmap de AI at Work; falta fijar app, service update, región, licencias y ventana de actualización ([release plans](https://learn.microsoft.com/en-us/dynamics365/release-plans/), [schedules](https://learn.microsoft.com/en-us/dynamics365/get-started/release-schedule)).
- Oracle publica contenido de readiness **26D** para Order Management, Financials y Warehouse Management; la Fase 1 mezcla 26A/26B/26D. Falta fijar módulo, release, entorno, feature flags y contrato ([readiness](https://docs.oracle.com/en/cloud/saas/readiness/news.html)).
- SAP expone documentación de S/4HANA Cloud Public Edition **2602** y otros documentos por release; falta decidir Public/Private/On-premise y la versión EWM compatible ([S/4HANA Cloud Public Edition](https://help.sap.com/docs/r/p/SAP_S4HANA_CLOUD), [comunicación EWM](https://help.sap.com/docs/SAP_S4HANA_ON-PREMISE/9832125c23154a179bfa1784cdc9577a/65cecb53ad377114e10000000a174cb4.html)).

**Gap:** ningún estado, pantalla o flujo de esos productos puede copiarse como regla de HOLAMIGO hasta contar con un release, licencia, configuración y prueba reproducible.

## 3. Gaps P0: país, impuestos, contabilidad y evidencia fiscal

| Gap de decisión | Lo que falta probar | Impacto si se asume | Clasificación / tipo | Cómo cerrarlo |
|---|---|---|---|---|
| Entidad y obligación tributaria | Razón social, NIT, responsabilidades RUT, régimen, actividad, sedes, obligados/no obligados y periodos. | Maestros, permisos, numeración y documentos pueden quedar atribuidos a la entidad equivocada. | **D/C/E — [PENDIENTE]** | Entrevista con responsable legal/contador y expediente vigente por entidad.
| Factura electrónica | Documentos aplicables, adquirente, vendedor, expedición, transmisión, validación previa, entrega, rechazo, contingencia, notas y proveedor tecnológico. DIAN publica normativa y documentación técnica con factura 1.9 y documento equivalente 1.0 ([normatividad](https://micrositios.dian.gov.co/sistema-de-facturacion-electronica/normatividad/), [documentación técnica](https://micrositios.dian.gov.co/sistema-de-facturacion-electronica/documentacion-tecnica/)). | No hay base para diseñar estados fiscales, numeración, reintentos ni “factura aceptada”. | **E — [STD OFICIAL] + [PENDIENTE]** | Matriz documento→anexo técnico→evento→estado→evidencia; validar ambiente habilitación y producción con asesor tributario y proveedor.
| Documento soporte | Cuándo una compra a no obligado requiere documento soporte, versión técnica, numeración, transmisión y correcciones ([DIAN](https://micrositios.dian.gov.co/sistema-de-facturacion-electronica/documento-soporte-adquisiciones-no-obligados/)). | Compras y egresos pueden quedar sin soporte aceptable; un “vale” interno no prueba obligación tributaria. | **C/E — [PENDIENTE]** | Casos reales con compras de bienes, servicios, anticipos y proveedores no obligados; dictamen contable/fiscal.
| Impuestos y retenciones | IVA, impuestos saludables u otros conceptos; retenciones, autorretenciones, ICA y reglas por producto, cliente, municipio y operación. | Precio, factura, cuentas por pagar, reportes y conciliación quedarían semánticamente incompletos. | **C/D/E — [PENDIENTE]** | Catálogo de impuestos aprobado por contador y asesor tributario, con vigencia, jurisdicción, base, tarifa, redondeo y documentos afectados.
| Notas, anulaciones y correcciones | Cuándo corresponde nota crédito/débito, reversa, factura de reemplazo, periodo abierto/cerrado y trazabilidad con documento original. | Borrado o edición silenciosa rompe linaje y puede generar doble reconocimiento. | **C/E — [PENDIENTE]** | Matriz de corrección por documento y escenario, revisada con contador y DIAN/proveedor tecnológico.
| Reconocimiento contable | Base adoptada, plan de cuentas, dimensiones, cierre, costo de inventario, deterioro, ingreso, anticipo, devolución y conciliación. | OMS/WMS podrían fabricar efectos financieros que sólo el contexto contable puede decidir. | **C/D — [STD OFICIAL] + [PENDIENTE]** | Política contable firmada y tabla de autoridad: hecho operativo, asiento generado, periodo, cuenta, evidencia y reverso.
| Retención y conservación | Plazos por tipo de documento/dato, exportación, custodia, acceso, bloqueo, anonimización y destrucción. | No se puede diseñar auditoría, backup, privacidad o supresión responsable. | **A/B/C/D/E — [PENDIENTE]** | Matriz legal de retención y cadena de custodia, con contador, legal, seguridad y responsables de cada contexto.

La compilación DIAN de la Resolución 227 de 2025 mantiene la adopción de factura 1.9 y documento equivalente 1.0, pero la existencia de la versión no resuelve por sí sola la obligación de una empresa concreta ni todos sus anexos y calendarios ([Resolución 227](https://www.dian.gov.co/normatividad/Paginas/Resolucion-000227-del-23092025.aspx), [texto compilado](https://normograma.dian.gov.co/dian/compilacion/docs/resolucion_dian_0227_2025.htm)). No se debe convertir esa observación en una conclusión de cumplimiento.

## 4. Gaps P0/P1 de seguridad, privacidad, auditoría y evidencia

La Ley Estatutaria 1581 de 2012 aplica al tratamiento de datos personales y exige, entre otros, finalidad, seguridad, confidencialidad y mecanismos para los derechos del titular; la SIC publica la ley y orientación oficial ([Ley 1581](https://sedeelectronica.sic.gov.co/transparencia/normativa/ley-estatutaria-1581-de-2012), [guía SIC](https://sedeelectronica.sic.gov.co/sites/default/files/boletin-juridico/boletin/docs/Guia-de-datos-2023.pdf)). Falta aterrizar el régimen al flujo real de CRM, contactos, actividades, adjuntos, dispositivos y terceros.

| Gap | Evidencia faltante | Impacto | Clasificación / prioridad | Cómo cerrarlo |
|---|---|---|---|---|
| Inventario de datos y finalidades | Campos personales, sensibles, financieros, fiscales, ubicación, evidencias, responsables/encargados, finalidades y transferencias. | Imposible decidir minimización, acceso, retención o exportación. | **A/B/D/E, P0** | Registro de tratamiento y mapa de datos CRM/OMS/ERP/WMS/integraciones con legal y seguridad.
| Identidad y autenticación | IdP, MFA, recuperación, cuentas compartidas, dispositivos confiables, sesiones, break-glass y revocación. | Operaciones sensibles no serían atribuibles ni revocables. | **A/B/D, P0** | Threat model, política de identidad y pruebas de alta/baja/cambio/compromiso; seleccionar controles ISO/NIST/ASVS aplicables.
| Autorización contextual | Quién puede ver o cambiar por empresa, sede, caja, almacén, equipo, territorio, periodo y tipo de documento. | Un RBAC plano podría permitir aprobar, ejecutar y revisar la misma operación. | **B/C/D, P0** | Matriz de permisos por escenario y SoD; probar conflictos, delegación, sustitución y excepción de supervisor.
| Auditoría de negocio | Eventos mínimos con actor, intención, resultado, antes/después, versión, origen, correlación, evidencia, política y corrección. | Un log técnico no reconstruye una recepción, cierre, devolución o nota fiscal. | **A/B/C, P0** | Catálogo por bounded context, esquema de evidencia, acceso independiente, exportación y pruebas de reconstrucción.
| Integridad y no repudio | Qué significa “integridad”, “firma”, “sello”, “no repudio” y cadena de custodia en cada documento. | Un hash o una foto podrían presentarse indebidamente como firma o prueba legal. | **A/E/D, P1** | Dictamen legal y contrato de proveedor de firma/evidencia; fijar identidad, certificado, timestamp, hash, revocación y verificación.
| Tiempo y offline | Fuente de reloj, zona, desfase, timestamp de negocio vs. recepción, eventos creados sin red y orden parcial. | Se puede atribuir una entrega, pago o aprobación a una hora falsa. | **A/B/C, P0** | Política de tiempo y escenarios offline; definir confianza, corrección y evidencia de reloj/dispositivo.
| Incidentes y continuidad | RTO/RPO, backup restaurable, respuesta, notificación, bloqueo, recuperación de cuenta, dependencia de terceros. | Disponibilidad o recuperación quedarían sin criterio aceptado. | **A/B/D/E, P1** | BIA, continuidad, pruebas de restauración y playbooks aprobados.

## 5. Gaps P0/P1 de operación offline, sincronización y concurrencia

No existe un estándar universal que diga qué transacciones de caja, WMS u OMS deben ser permitidas offline ni cómo resolver conflictos de negocio. RFC 9110 sí define precondiciones HTTP como `If-Match` para evitar *lost updates*, pero deja la semántica del recurso al sistema que lo recibe ([RFC 9110](https://www.rfc-editor.org/rfc/rfc9110.html)). Por lo tanto, el siguiente diseño es **[PAT ARQ] pendiente**, no una consecuencia automática de HTTP:

| Decisión pendiente | Preguntas que deben responderse | Riesgo | Clasificación / prioridad | Cómo cerrarla |
|---|---|---|---|---|
| Alcance offline | ¿Qué puede capturar un cajero, receptor, picker o repartidor sin red? ¿Qué nunca puede confirmarse offline: pago, factura, despacho, aprobación? | Confirmar hechos irreversibles sin autoridad actual. | **C/D, P0** | Taller por rol y dispositivo; tabla comando→permitido offline→evidencia→límite.
| Identidad local | ¿Cómo se autentica el dispositivo, se revoca acceso y se rota una credencial sin conexión? | Cuenta compartida, suplantación o dispositivo perdido. | **A/D, P0** | Threat model y prueba de alta/baja/revocación offline; aprobación de seguridad.
| Cola y reintentos | ¿Cuál es la clave idempotente, cuánto se retiene, qué ocurre tras timeout y cuándo se pasa a dead-letter? | Doble cobro, doble movimiento, doble recepción o mensajes perdidos. | **A/B/E, P1** | Contrato de mensajes, tabla de estados, reintentos y pruebas de duplicado/reordenamiento.
| Conflicto | ¿Se rechaza, se fusiona, se compensa o se crea excepción cuando dos dispositivos cambian la misma línea? | Sobrescritura silenciosa de cantidad, precio, reserva o estado. | **A/B/C, P0** | Matriz de conflicto por agregado; `ETag` puede proteger concurrencia, pero la resolución debe ser del dueño del dominio.
| Orden causal | ¿Importa hora de dispositivo, secuencia local, versión del agregado o recepción del servidor? | Marcar entrega antes de picking o aplicar reverso antes del hecho original. | **A/C/E, P1** | Definir versión/causalidad y casos de mensajes tardíos; no ordenar sólo por timestamp.
| Reconciliación humana | ¿Quién revisa pendientes, conflictos y mensajes rechazados? ¿Qué evidencia puede corregir? | El sistema queda “sincronizado” técnicamente pero no operativamente. | **B/D, P1** | Diseñar bandeja de excepciones con owner, SLA, decisión, motivo y reintento/reversa.

## 6. Gaps P0 de procesos reales y escenarios de aceptación

La Fase 1 contiene flujos de proveedores y abstracciones analíticas; no prueba cómo opera una empresa concreta. Antes de diseño, falta observar y aprobar el proceso real, no sólo entrevistar el estado ideal.

| Proceso / actor | Evidencia faltante | Impacto DDD | Clasificación / prioridad | Cómo cerrarlo |
|---|---|---|---|---|
| Caja y turnos | Apertura, fondo, medios, retiros, egresos, devoluciones, entrega de turno, arqueo ciego, diferencias y cierre posterior. | Puede cambiar el agregado de sesión, autoridad de aprobación y definición de saldo esperado. | **C/D, P0** | Observación de turnos reales + documentos usados + 3 casos normales y 3 diferencias.
| Compras y cuentas por pagar | Solicitud, cotización, orden, recepción parcial/dañada, factura, matching, anticipo, pago y excepción. | Define si recepción, factura y pago son hechos independientes y quién aprueba cada excepción. | **C/D, P0** | Trazar expedientes reales de extremo a extremo; contador y compras validan la matriz.
| Recepción y WMS | Muelle, cuarentena, lote/serie, vencimiento, putaway, conteo, ajuste, picking, packing, staging y despacho. | Define qué significa “disponible” y cuándo nace cada hecho físico. | **C/D, P0** | Shadowing en almacén y pruebas con faltante, daño, sobreentrega y conteo discrepante.
| Ventas/CRM | Lead, cuenta, persona, relación, actividad, consentimiento, oportunidad, cotización, aceptación y recompra. | Define cardinalidad persona–cuenta, propiedad de cartera y frontera CRM→OMS. | **C/D, P0** | Entrevistas + muestras de historial; aprobar definición de aceptación y no-contactar.
| OMS y fulfillment | Canales, duplicados, precio vigente, crédito/hold, promesa, reserva, split, backorder, sustitución, cancelación y devolución. | Define agregados, políticas de cambio y estados independientes. | **C/D, P0** | Taller con ventas, operación, WMS, transporte y finanzas; convertir casos en escenarios verificables.
| Devoluciones y posventa | Elegibilidad, RMA, recepción, inspección, disposición, reemplazo, crédito/reembolso y reclamación. | Evita que CRM, OMS o ERP fabriquen una devolución completa por una solicitud inicial. | **C, P1** | Seguir casos reales y aprobar máquina de estados por devolución y corrección financiera.
| Correcciones | Qué se puede editar, anular, compensar, reabrir o corregir después de cierre, factura, despacho o pago. | Determina inmutabilidad, reversas, periodos cerrados y linaje. | **C/D/E, P0** | Política firmada por negocio/contador/legal con ejemplos de cada documento.

### Escenarios mínimos que deben cerrarse con evidencia

1. Compra de 10 unidades; llegan 8, una dañada; factura por 10; anticipo y retiro de caja.
2. Pedido de 15 unidades; se despachan 10; quedan 5; factura y pago parciales; devolución de 1 dañada.
3. Dos operadores capturan la misma recepción o el mismo pago durante una caída de red.
4. Cambio de razón social/NIT o dirección después de una cotización, pedido o factura.
5. Conteo discrepante con ajuste sobre umbral y conflicto de segregación de funciones.
6. Mensaje externo duplicado, tardío, rechazado y reintentado después de una respuesta perdida.

## 7. Gaps P0/P1 de maestros, referencias y ownership

| Maestro / referencia | Decisión que falta | Evidencia requerida | Clasificación / prioridad | Cómo cerrarla |
|---|---|---|---|---|
| Empresa legal y sede | Si una sede es ubicación operativa, unidad contable, punto fiscal o las tres; multiempresa y propiedad de stock. | Organigrama, RUT, plan contable, contratos y operación real. | **C/D, P0** | Catálogo de organizaciones y reglas de ownership aprobadas.
| Persona, organización y cliente | Cardinalidad, identidad legal, representante, contacto compartido, cambio de razón social y merge. | Casos reales y criterio legal/fiscal. | **C/D, P0** | Modelo de identidad contextual y política de deduplicación/fusión.
| Producto, presentación y UOM | SKU interno, GTIN, variantes, conversiones, peso, lote/serie, vencimiento y sustitutos. | Catálogo vigente, etiquetas, documentos de compra/venta y socios GS1 si existen. | **C/D/E, P0** | Diccionario de producto/UOM con owner, vigencia, equivalencias y pruebas.
| Almacén y ubicación | Propietario, zonas, estados, cuarentena, tránsito, staging y disponibilidad. | Layout y recorrido observado. | **C/D, P0** | Catálogo de ubicaciones y política de disponibilidad/reserva.
| Precio y condiciones | Lista, cliente, vigencia, moneda, descuento, impuesto, aprobación y snapshot en pedido. | Contratos/tarifarios y pedidos reales. | **C/D, P0** | Política de precio versionada y autoridad OMS/ERP.
| Cuenta financiera y medios de pago | Caja, banco, wallet, proveedor de pagos, moneda, conciliación y titular. | Plan de cuentas, contratos bancarios y comprobantes. | **C/D/E, P0** | Catálogo financiero y matriz pago reportado/verificado/aplicado/conciliado.
| Impuestos y documentos | Código, jurisdicción, tarifa, vigencia, base, redondeo, documento y cuenta. | Matriz del contador y normativa DIAN aplicable. | **C/D/E, P0** | Maestro fiscal versionado; no hardcodear tarifas en dominio.
| Usuarios, roles y equipos | Relación usuario–empleado–rol–sede–equipo, delegación y baja. | Nómina/operación y matriz SoD. | **A/B/D, P0** | Identity map y autorización contextual aprobados.
| Transportista/canal/banco | Identificador externo, capacidades, estados, SLA, evidencias y dueño de contrato. | Contrato, sandbox, payloads y contacto operativo. | **E/D, P1** | Registro de integración y prueba de contrato por socio.

## 8. Gaps P1 de integraciones externas

| Integración | Lo que todavía no está probado | Impacto | Clasificación / tipo | Cómo cerrarlo |
|---|---|---|---|---|
| DIAN / proveedor tecnológico | API o mecanismo exacto, ambientes, credenciales, límites, certificados, contingencia, recepción y estados de rechazo. | Facturación no sería operable ni auditable. | **E — [STD OFICIAL] + [PROVEEDOR] + [PENDIENTE]** | Contrato, documentación del proveedor, sandbox, payloads aprobados y prueba de punta a punta.
| Banco | Formato de extracto, fecha valor, referencias, comisiones, reversos, frecuencia y límites de consulta. | Conciliaciones falsas o pagos duplicados. | **E — [PROVEEDOR] + [PENDIENTE]** | Contrato bancario, muestras anonimizadas y reglas de match revisadas por tesorería.
| Proveedor de pagos | Autorización, captura, liquidación, reversa, chargeback, webhook, firma y reintento. | Confundir autorización o webhook con dinero conciliado. | **E — [PENDIENTE]** | Sandbox, contrato, matriz de estados externos→locales e idempotencia.
| Transporte / prueba de entrega | Carrier, tracking, entregas parciales, intento fallido, receptor, geolocalización, foto/firma y corrección. | OMS podría marcar entrega sin evidencia suficiente. | **E/C — [PENDIENTE]** | Contrato y payload de POD; legal define valor de la evidencia.
| Correo, calendario y mensajería | Cuenta emisora, consentimiento, rebotes, respuesta, aceptación, trazabilidad y límites de API. | Actividad CRM podría interpretarse indebidamente como pedido o consentimiento. | **E/C — [PENDIENTE]** | Pruebas y política de qué constituye contacto, consentimiento o aceptación.
| GS1/EDI/EPCIS | Socios, mensajes, claves, release, semántica y responsabilidad de cada evento. | Sobre-modelar una integración no requerida o romper interoperabilidad. | **E — [STD OFICIAL] + [PENDIENTE]** | Caso de uso y contrato del socio antes de seleccionar el estándar y la versión.
| Identidad/firma/almacenamiento | Proveedor, residencia, cifrado, retención, exportación, revocación, disponibilidad y evidencia. | Dependencia crítica sin garantía de custodia o cumplimiento. | **E/A/D, P1** | Due diligence, DPA/contrato, pruebas de disponibilidad, exportación y verificación.

## 9. Gaps P1 de métricas y observabilidad

APQC puede aportar un lenguaje y medidas de proceso, y OpenTelemetry publica especificación y convenciones versionadas (al corte, especificación 1.62.0 y semantic conventions 1.44.0, [OpenTelemetry specs](https://opentelemetry.io/docs/specs/)). Ninguna de esas fuentes decide qué significa “pedido cumplido”, “disponibilidad”, “venta”, “tiempo de entrega” o “caja cuadrada” para HOLAMIGO.

| Métrica / tablero | Decisiones faltantes | Impacto | Clasificación / prioridad | Cómo cerrarlo |
|---|---|---|---|---|
| Pedido y servicio | Numerador/denominador, línea vs. pedido, parcialidad, backorder, cancelación, devolución, zona horaria y fecha de promesa. | KPIs incompatibles entre OMS, WMS y gerencia. | **B/C/D, P1** | Ficha de métrica con fórmula, owner, fuente, grano, ventana, filtros y ejemplos.
| Inventario | Físico, reservado, en tarea, disponible, bloqueado, cuarentena, costo y fecha de corte. | Prometer stock no elegible o comparar saldos distintos. | **B/C, P1** | Diccionario de métricas WMS y reconciliación con ERP.
| Finanzas/caja | Esperado vs. declarado, conciliado vs. aplicado, fecha de operación vs. valor, moneda, redondeo y periodo. | Diferencias de caja y bancos pueden parecer el mismo indicador. | **B/C/D, P1** | Fichas aprobadas por tesorería/contabilidad y casos de cierre.
| CRM | Qué es lead, conversión, oportunidad estancada, actividad efectiva, cobertura y pérdida. | Pipeline inflado o comparaciones injustas entre equipos. | **B/C/D, P1** | Fórmulas y eventos de entrada/salida, con tratamiento de duplicados y oportunidades sin importe.
| Integraciones | Latencia, éxito, rechazo, duplicado, reintento, DLQ, edad de pendiente y reconciliación. | “Integrado” podría significar sólo que el mensaje fue recibido. | **A/B/E, P1** | SLO/SLA, estados de mensaje y tablero de salud por adapter.
| Auditoría y seguridad | Cobertura de eventos, tiempo de detección/respuesta, revisiones de privilegio, restauración, incidentes y excepciones. | No se puede demostrar control ni priorizar riesgo. | **A/B/D, P1** | Métricas de control con evidencia, owner, frecuencia y umbral.

## 10. Gaps P0/P1 de decisiones DDD

DDD es aquí **[PAT ARQ]**, no un estándar oficial de comercio. La guía de Microsoft sobre análisis de dominio sirve como referencia arquitectónica, pero no prescribe una descomposición ni convierte automáticamente una microapp en microservicio ([Microsoft domain analysis](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/domain-analysis)). Antes de diseñar hay que cerrar:

| Decisión DDD | Pregunta de autoridad | Evidencia faltante | Prioridad | Criterio de cierre |
|---|---|---|---:|---|
| Bounded contexts | ¿Dónde viven las invariantes de CRM, OMS, WMS, ERP, identidad, evidencia e integración? | Escenarios reales y tabla de decisiones por contexto. | P0 | Context map con upstream/downstream, lenguaje, hechos y límites aprobados.
| Agregados y transacciones | ¿Qué debe ser atómico localmente y qué puede ser eventual? | Casos de concurrencia, offline, parcialidad y corrección. | P0 | Invariantes por agregado + transacción local + escenarios de fallo.
| Sistemas maestros | ¿Quién puede crear/cambiar cada entidad y quién sólo conserva snapshot/referencia? | Maestros, contratos y owners. | P0 | Matriz de autoridad por campo y flujo de cambio.
| Identidad y correlación | ¿Qué identifica una entidad dentro de HOLAMIGO y qué identifica un socio? | Casos multiempresa, merge, duplicados y externos. | P0 | Política de ID interno, clave externa por scope, correlación y deduplicación.
| Estados | ¿Cuál es el ciclo de cada dimensión y qué no significa cada estado? | Procesos observados y excepciones. | P0 | Máquinas por pedido/línea/tarea/entrega/factura/pago/actividad, no enum global.
| Hechos y comandos | ¿Qué hecho confirmado puede publicar cada contexto y qué solicitud puede aceptar? | Integraciones y dueños. | P1 | Contratos versionados con semántica, evidencia, idempotencia y rechazo.
| Corrección | ¿Se enmienda, compensa, revierte o reabre? ¿Quién lo autoriza? | Política contable/fiscal/operativa. | P0 | Matriz de corrección por documento, periodo y contexto.
| Read models | ¿Qué vista transversal es sólo proyección y qué dato puede volver al dueño? | Casos de consulta y latencia aceptable. | P1 | Ownership de escritura, frescura, reconstrucción y tolerancia a inconsistencia.
| Despliegue | ¿Qué presión real exige separar runtime, base o equipo? | Volumen, autonomía, riesgo, integraciones y operación. | P2 | Decisión posterior a límites; no inferir microservicios desde el nombre microapp.

### 10.1 Decisiones que no deben cerrarse por imitación de proveedor

- `Order.status = completed` no puede ser la verdad de entrega, facturación, cobro y devolución.
- `Invoice` no nace necesariamente al crear un pedido.
- `Payment` no se infiere de una entrega ni de un comprobante de transferencia.
- `PickList` o una tarea asignada no prueba despacho.
- GTIN/GLN/SSCC no son automáticamente IDs internos.
- Estados `Draft/Paid/Closed/Cancelled` de un proveedor no son el vocabulario de HOLAMIGO.
- BPMN, APQC, ISO, NIST, OWASP, GS1 e IFRS no autorizan por sí mismos una regla comercial, una política contable ni una integración.

## 11. Plan de cierre ordenado

### Puerta P0 — no iniciar diseño detallado sin esto

1. Expediente jurídico/contable por entidad: RUT, obligaciones, grupo contable, documentos y asesor responsable.
2. Ownership de empresa, sede, parte, producto/UOM, stock, precio, cuenta financiera y documento.
3. Observación de procesos reales y aprobación de escenarios, excepciones y correcciones.
4. Threat model, mapa de datos personales, identidad, SoD, auditoría, retención y continuidad.
5. Contratos/ambientes de DIAN, banco, pagos, transporte y cualquier canal obligatorio.
6. Context map, bounded contexts, autoridades, invariantes y política de IDs.

### Puerta P1 — no comprometer contratos ni adapters sin esto

1. Perfil de contratos: OpenAPI/JSON Schema, eventos, idempotencia, correlación, reintentos y compatibilidad.
2. Política offline/sync, conflictos, reloj, orden, cola, DLQ y resolución humana.
3. Adopción GS1/EPCIS/EDI sólo con socio y caso de intercambio verificados.
4. Catálogo de métricas, SLO/SLA y observabilidad por proceso e integración.
5. Versiones, licencias, módulos, regiones, entornos y calendarios de actualización de proveedores.

### Puerta P2 — cerrar antes de escalar o certificar

1. PCF adaptado a procesos y medidas HOLAMIGO.
2. Convención BPMN y programa de auditoría.
3. Pruebas de restauración, capacidad, latencia y reconstrucción de read models.
4. Decisión de despliegue físico basada en volumen, equipos, autonomía y riesgo, no en moda arquitectónica.

## 12. Evidencia de entrada reutilizada

Este documento fue construido después de leer los seis documentos de Fase 1 y los patrones existentes al momento de la lectura:

- [`01-ERP.md`](../research/01-ERP.md): caja, compras, recepción, factura, pago y conciliación.
- [`02-WMS.md`](../research/02-WMS.md): ubicaciones, recepción, putaway, conteo, picking, packing, disponibilidad y excepciones.
- [`03-OMS.md`](../research/03-OMS.md): pedido, promesa, hold, cambios, parcialidad, entrega y devolución.
- [`04-CRM.md`](../research/04-CRM.md): persona, organización, relación, lead, oportunidad, actividad, consentimiento e historial.
- [`05-COMPARATIVE-ANALYSIS.md`](../research/05-COMPARATIVE-ANALYSIS.md): límites, hechos, microapps, trade-offs y pendientes.
- [`06-SOURCES.md`](../research/06-SOURCES.md): índice de fuentes de ERPNext/Frappe, Microsoft Dynamics 365, Oracle Fusion, SAP, APQC y diseño.
- [`01-STANDARDS.md`](01-STANDARDS.md), [`02-COMMON-PATTERNS.md`](02-COMMON-PATTERNS.md), [`03-DOMAIN-SPECIFIC-RULES.md`](03-DOMAIN-SPECIFIC-RULES.md) y [`04-REUSE-MATRIX.md`](04-REUSE-MATRIX.md): clasificación A–E, límites de reutilización, reglas de dominio, auditoría, offline, integración y pendientes ya identificados.

La evidencia de proveedor de la Fase 1 se conserva como **[PROVEEDOR]**. Los patrones arquitectónicos se conservan como **[PAT ARQ]**. Ninguno se presenta como estándar oficial ni como respuesta ya aprobada por HOLAMIGO.

