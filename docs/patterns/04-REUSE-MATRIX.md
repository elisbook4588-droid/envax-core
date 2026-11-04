# HOLAMIGO CORE · Fase 2 · 04 — Matriz crítica de reutilización

**Corte de investigación:** 2026-11-03. **Alcance:** estándares, patrones y límites de reutilización para ERP, WMS, OMS y CRM. **No es:** especificación de Laravel, diseño de tablas, contrato de API ni decisión de despliegue.

## 0. Cómo leer esta matriz

La matriz reutiliza la Fase 1, pero **no repite sus modelos**. `01-ERP.md` separa orden, recepción, factura, pago y conciliación; `02-WMS.md` separa intención logística de hecho físico; `03-OMS.md` separa pedido, línea, fulfillment, entrega y devolución; `04-CRM.md` separa relación, persona, oportunidad, actividad y cliente transaccional. `05-COMPARATIVE-ANALYSIS.md` demuestra por qué compartir nombres no autoriza a compartir invariantes.

Cada hallazgo tiene dos etiquetas distintas:

### Clasificación de reutilización

| Clase | Significado en HOLAMIGO | Regla de diseño |
|---|---|---|
| **A — Infraestructura universal** | Control técnico o de plataforma necesario en todos o casi todos los contextos. | Se puede centralizar como plataforma, librería o servicio; no debe convertirse en autoridad de negocio. |
| **B — Capacidad empresarial reutilizable** | Capacidad funcional transversal con lenguaje y ciclo propios. | Puede ser microapp o módulo compartido, pero recibe las políticas del contexto consumidor. |
| **C — Regla específica de dominio** | Invariante cuyo significado depende de CRM, OMS, WMS o ERP. | No se generaliza por tener el mismo verbo, campo o estado. |
| **D — Configuración de empresa** | Valor, política, umbral, rol, calendario o catálogo decidido por cada empresa/sede/proceso. | Se versiona, audita y aplica con alcance explícito; no se hardcodea como estándar. |
| **E — Integración externa** | Contrato, adapter, formato o hecho proveniente de banco, transportista, fiscalidad, GS1 u otro sistema. | Se aísla detrás de un anti-corruption layer; el mensaje recibido no cambia por sí solo la autoridad local. |

### Tipo de evidencia

| Marca | Qué significa | Qué **no** significa |
|---|---|---|
| **Estándar oficial** | Norma o especificación publicada por su organismo responsable: ISO, IEC, OMG, IFRS o GS1. | No significa que HOLAMIGO deba certificarse, implementar toda la norma o copiar su vocabulario de datos. |
| **Marco/taxonomía oficial** | Marco oficial de APQC o catálogo oficial de controles de NIST. | No es una regla transaccional ni un modelo universal de entidades. |
| **Práctica de proveedor** | Capacidad documentada por ERPNext, Microsoft, Oracle o SAP. | No es estándar del dominio ni prueba de portabilidad. |
| **Patrón arquitectónico** | Recomendación de modelado derivada del análisis, no una norma externa. | No es una funcionalidad existente ni una garantía de consistencia. |
| **Pendiente** | Requiere decisión de negocio, asesoría contable/fiscal/legal, versión concreta o prueba. | No debe presentarse como hecho implementable. |

**Fuente local:** los identificadores `F##`, `M##`, `O##`, `S##` y `A##` remiten a [`docs/research/06-SOURCES.md`](../research/06-SOURCES.md); las secciones citadas de los cuatro documentos de dominio son la evidencia de aplicación. Una fila marcada como patrón arquitectónico se expresa como propuesta de HOLAMIGO, no como capacidad de un proveedor.

## 1. Criterios críticos de reutilización

Un concepto es candidato a reutilización solo si supera **todos** los criterios siguientes:

1. **Semántica estable:** significa lo mismo fuera de un único contexto; si cambia el significado, compartir solo una referencia, no el agregado.
2. **Autoridad explícita:** existe un único dueño del hecho; un consumidor no puede inferirlo por una etiqueta o por coincidencia numérica.
3. **Invariante común:** la regla se mantiene ante parcialidad, reversa, duplicado, concurrencia y corrección.
4. **Contrato mínimo:** se puede intercambiar identidad, referencia, versión, evidencia y resultado sin filtrar la política interna del contexto.
5. **Evolución independiente:** una modificación de ERP no obliga a cambiar CRM, WMS u OMS si el hecho compartido conserva su contrato.
6. **Aplicabilidad comprobada:** se distingue estándar oficial, práctica de proveedor, patrón propio o pendiente; una demo no prueba cumplimiento.
7. **Costo de coordinación justificado:** centralizar reduce duplicación sin introducir un mega-agregado, transacción distribuida o dependencia operacional innecesaria.

**Decisión:** la reutilización preferida es, en orden, **referencia estable → contrato de hecho confirmado → capacidad transversal → librería técnica**. Compartir una tabla, enum o endpoint no es evidencia de reutilización sana.

## 2. Estado de estándares y marcos a aplicar

| Referencia | Versión/estado verificado al corte | Aplicabilidad | Clasificación y cautela |
|---|---|---|---|
| [APQC PCF](https://www.apqc.org/process-frameworks) / [FAQ](https://www.apqc.org/process-frameworks/pcf-faqs) | APQC publica **Cross-Industry PCF 8.0** como versión más reciente en su página y FAQ. | Útil para nombrar, agrupar, comparar y medir procesos de ERP/WMS/OMS/CRM. | **Marco/taxonomía oficial.** No es estándar ISO, modelo de datos, workflow ni catálogo de microapps. Los códigos y la licencia/edición que se adopten quedan por fijar. |
| [GS1 General Specifications](https://ref.gs1.org/standards/genspecs/) | Especificación GS1 oficial; la versión debe resolverse desde el repositorio oficial antes de congelar el contrato. | Identificación de artículos, partes, ubicaciones, unidades logísticas y eventos de trazabilidad. | **Estándar oficial GS1.** GTIN, GLN, SSCC o lote/serie no sustituyen IDs internos ni prueban propiedad, recepción o entrega. |
| [GS1 EPCIS](https://ref.gs1.org/standards/epcis/archive) | El archivo GS1 identifica **EPCIS 2.0.1** (publicado 2025-07-01) como versión más reciente listada. | Visibilidad de eventos entre organizaciones/sistemas para supply chain, no como libro mayor de inventario. | **Estándar oficial GS1.** Es contrato de eventos de visibilidad; la autoridad del saldo y la aceptación local siguen siendo de WMS/ERP. |
| [GS1 Digital Link URI Syntax](https://ref.gs1.org/standards/digital-link/uri-syntax/1.7.0/) | La referencia oficial consultada es **1.7.0**. | Resolver/transportar identificadores y calificadores (p. ej., GTIN + lote/serie). | **Estándar oficial GS1.** No convertir la URI en identidad comercial completa ni en regla de inventario. |
| [BPMN 2.0.2](https://www.omg.org/spec/BPMN/) | OMG mantiene **BPMN 2.0.2**, formal, enero de 2014, con PDF normativo y metamodelos. | Documentar procesos, excepciones, roles y límites de ERP/WMS/OMS/CRM. | **Estándar oficial OMG.** Es notación/especificación; no obliga a usar un motor BPM ni define entidades, permisos o transacciones. |
| [ISO 9001](https://www.iso.org/standard/9001?browse=ics) | La página oficial de ISO reporta **ISO 9001:2026, edición 6, 2026-09**, reemplazando 2015; la transición y adopción nacional deben confirmarse con el organismo certificador. | Gestión de calidad: procesos controlados, satisfacción, evaluación y mejora; relevante para evidencias, no para modelar pedidos. | **Estándar oficial ISO, certificación voluntaria.** No es un modelo de dominio ni una exigencia de que cada microapp sea certificable. |
| [ISO 19011](https://www.iso.org/standard/19011) | ISO reporta **ISO 19011:2026, edición 4, 2026-05**, que reemplaza 2018. | Guía para programas y ejecución de auditorías de sistemas de gestión. | **Estándar oficial ISO.** Orienta auditoría y competencia; no reemplaza controles de acceso, retención ni evidencia definida por la empresa. |
| [ISO/IEC 27001](https://www.iso.org/standard/27001) | **ISO/IEC 27001:2022, edición 3, 2022-10**, con una enmienda en el registro oficial. | Sistema de gestión de seguridad de la información, riesgos, controles y mejora. | **Estándar oficial ISO/IEC.** La certificación no prueba por sí sola que una regla de negocio sea correcta. |
| [ISO/IEC 27002](https://www.iso.org/standard/75652.html) | **ISO/IEC 27002:2022, edición 3, 2022-02**. ISO indica que no es certificable y sirve como guía de controles. | Catálogo de controles de seguridad para acceso, criptografía, incidentes y protección de información. | **Estándar oficial ISO/IEC de guía, no certificable.** No se debe presentar como ley ni como una arquitectura de aplicación completa. |
| [NIST SP 800-53](https://csrc.nist.gov/pubs/sp/800/53/r5/upd1/final) | Rev. 5; la página oficial registra una actualización 5.2.0 en 2025 y también conserva material derivado 5.1. | Controles de seguridad, privacidad, auditoría y accountability para adaptar a riesgos. | **Marco/catálogo oficial NIST, no ISO ni certificación universal.** Úsese como referencia de controles, con alcance y perfil de riesgo HOLAMIGO. |
| [IFRS Conceptual Framework](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/) | Marco revisado **2018**, efectivo para políticas de entidades que lo usan según las condiciones de IFRS. | Separar hecho económico, reconocimiento, medición, presentación y revelación. | **Marco oficial IFRS.** No sustituye NIIF/IFRS aplicable, regulación colombiana, política contable ni asesoría profesional. |
| [IAS 2 Inventories](https://www.ifrs.org/issued-standards/list-of-standards/ias-2-inventories/) | Estándar IAS 2 vigente en la página IFRS consultada. | Costos, deterioro a valor neto realizable y fórmulas de costo; relevante para la frontera WMS–ERP. | **Estándar oficial IFRS.** WMS no debe decidir por sí solo valoración contable o deterioro. |
| [IFRS 9 Financial Instruments](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-9-financial-instruments/) | IFRS 9 vigente; la página registra enmiendas de clasificación/medición emitidas en 2024. | Reconocimiento y medición de activos/pasivos financieros, cuentas por cobrar y pérdidas crediticias esperadas. | **Estándar oficial IFRS.** No convierte un pago reportado por un canal en pago contabilizado o liquidado. |
| [IFRS 15 Revenue](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-15-revenue-from-contracts-with-customers/) | IFRS 15 efectivo para periodos desde 2018; su revisión posterior a implementación fue completada. | Separar contrato, obligaciones de desempeño, precio, asignación y satisfacción; relevante para OMS–ERP. | **Estándar oficial IFRS.** No prescribe el workflow comercial ni autoriza que OMS facture sin política contable/fiscal. |

### Aplicabilidad y versión: regla de no sobreafirmación

Las páginas oficiales pueden ser dinámicas, versionadas por release o estar bajo transición. Por eso, la matriz registra la **evidencia disponible al corte**, pero deja como **D/P** la versión adoptada por HOLAMIGO, la adopción nacional, el perfil de controles, la política contable y la licencia. Ningún proveedor citado en Fase 1 convierte su implementación en estándar oficial.

## 3. Matriz A — Infraestructura universal

| ID | Elemento reutilizable | Dependencias | Riesgo de reutilizarlo mal | Candidato de plataforma | Evidencia/tipo |
|---|---|---|---|---|---|
| A-01 | Identidad técnica, autenticación, autorización y segregación de funciones | Directorio/IdP, roles, empresa/sede, políticas de acceso | Confundir usuario con persona, cliente, operador o aprobador; autorización global sin contexto | **Identity & Access** | [05 §2.1, §5.1]; patrón arquitectónico + controles ISO/IEC 27001/27002 y NIST AU/AC |
| A-02 | Identificador estable, correlación, idempotency key y deduplicación | Canal, productor, ventana y versión de contrato | Crear dos pagos, dos recepciones o dos pedidos por reintento; deduplicar registros legítimamente distintos | **Integration Kernel** | [05 §2.1, §5.1]; patrón arquitectónico; EPCIS aporta visibilidad, no idempotencia local |
| A-03 | Reloj, timestamp, zona horaria y orden de recepción vs. tiempo de negocio | Fuente de tiempo, dispositivo, operación offline | Inventar causalidad por orden de mensajes; fechar una entrega con la hora del consumidor | **Platform Time & Correlation** | [02 §10, §14; 03 §K]; patrón arquitectónico; pendiente de política offline |
| A-04 | Cifrado en tránsito/reposo, gestión de secretos, rotación y minimización | KMS, proveedor de identidad, clasificación de datos | Exponer credenciales o datos personales; cumplir “cifrado” sin control de llaves | **Security Foundation** | ISO/IEC 27001:2022, 27002:2022; estándar oficial + configuración pendiente |
| A-05 | Registro técnico de seguridad y disponibilidad: acceso, error, configuración, integración | Observabilidad, almacenamiento protegido, sincronización de tiempo | Loguear secretos/PII o permitir que logs mutables sean la única auditoría | **Observability** | NIST SP 800-53 Rev.5 AU-2/AU-3/AU-9/AU-11; marco oficial + patrón arquitectónico |
| A-06 | Resiliencia: reintento con backoff, timeout, circuit breaker, dead-letter y replay controlado | Contrato externo, clasificación de errores, operación idempotente | Reprocesar un hecho financiero o físico; ocultar mensajes rechazados | **Integration Runtime** | [05 §2.1, §2.2]; patrón arquitectónico, no estándar comercial |
| A-07 | Control de concurrencia y versionado técnico | Identidad de agregado, versión, política de conflicto | Doble picking, doble aprobación o sobreaplicación de pago | **Transaction/Concurrency Kernel** | [02 §10; 05 §5.1]; patrón arquitectónico; invariantes C siguen locales |
| A-08 | Protección de respaldos, restauración probada y retención técnica | RPO/RTO, clasificación, jurisdicción, evidencia | Tener copias sin restaurabilidad, retener datos más de lo permitido o borrar evidencia | **Backup & Retention Foundation** | ISO/IEC 27001/27002 + ISO 19011 para auditoría; configuración y legal pendiente |
| A-09 | Evidencia de integridad de mensajes y documentos (hash, versión, actor, origen) | Identidad, tiempo, almacenamiento y retención | Llamar “no repudio” a un hash sin identidad, firma o cadena de custodia | **Evidence Foundation** | NIST AU-3/AU-10/AU-11; patrón arquitectónico + pendiente legal |

**Decisión A:** estas capacidades son transversales, pero no deben conocer `Pedido`, `Stock`, `Factura`, `Oportunidad` o `Pago` como autoridad. La plataforma registra contexto y evidencia; cada dominio decide si el hecho es válido.

## 4. Matriz B — Capacidades empresariales reutilizables

| ID | Capacidad | Dependencias | Riesgo de reutilizarla mal | Candidato a microapp | Evidencia/tipo |
|---|---|---|---|---|---|
| B-01 | Referencias maestras y resolución de identidad: empresa, sede, persona/organización, producto/UOM, referencia externa | Ownership por contexto, versionado, alias, datos maestros | Mega-agregado que decide CRM, stock, precio, fiscalidad y contabilidad simultáneamente | **Identity & References** | [05 §2.2, §4.1; 04 §D2; 02 §2]; patrón arquitectónico; GS1 puede aportar claves externas |
| B-02 | Workflow de aprobación y decisión | Política del consumidor, roles, umbrales, evidencia y vencimiento | “Aprobado” genérico que libera cualquier cosa; mismo aprobador para capturar y autorizar | **Approvals & Exceptions** | [05 §2.2, §5.1]; patrón arquitectónico; ISO 9001/19011 inspiran control/auditoría, no reglas de negocio |
| B-03 | Gestión de excepciones como trabajo tipado | Tipo, severidad, dueño, SLA, motivo, resolución y evidencia | Una bandeja común aplica remedios comunes a short pick, hold, pago no identificado y duplicado CRM | **Exception Desk** | [05 §2.1, §5.2, §7; 02 §11; 03 §K]; patrón arquitectónico |
| B-04 | Audit trail de negocio y lineage documental | Actor, antes/después, correlación, motivo, retención, lectura independiente | Log técnico presentado como auditoría de negocio; editar el hecho original | **Audit & Evidence** | [05 §2.2, §4.1; 01 §N7; 02 §7; 04 §N6]; patrón arquitectónico + NIST/ISO |
| B-05 | Inbox/gateway de integración | Claves externas, contratos, estados de aceptación/rechazo y reintentos | Gateway se vuelve sistema maestro o confirma una operación que solo recibió | **Integration Gateway** | [05 §2.2, §4.2, §7; 03 §H]; patrón arquitectónico; E externo por adapter |
| B-06 | Lineage y referencias entre documentos | Identidad documental, relación de origen, versión y compensación | Tratar un vínculo como transferencia de efecto: pedido = factura = pago | **Document Lineage** | [05 §2.1, §2.2; 01 §G/H; 03 §G]; patrón arquitectónico |
| B-07 | Asignación de tareas, prioridad y vencimiento | Tipo de trabajo, rol, SLA y política del contexto | Forzar la misma transición/SLA a actividad CRM, tarea WMS y compensación OMS | **Work Queue** | [05 §2.2; 02 §5; 03 §N; 04 §D3]; patrón arquitectónico con políticas locales |
| B-08 | Read models y tableros cruzados | Eventos confirmados, latencia, ownership de métricas y reconstrucción | Escribir de vuelta desde una vista, derivar estados financieros/físicos por heurística | **Read Models/Reporting** | [05 §2.2, §7]; patrón arquitectónico; APQC PCF sirve para métricas, no para autoridad |
| B-09 | Contratos de evidencia y adjuntos referenciados | Clasificación, tamaño, hash, permisos, retención y origen | Un archivo adjunto prueba por sí mismo entrega, pago, consentimiento o firma | **Evidence Registry** | [01 §G/N; 03 §G; 04 §G]; patrón arquitectónico + pendiente legal |

**Decisión B:** una capacidad transversal puede empezar como librería o módulo dentro del monolito modular. Extraerla como microapp solo se justifica si tiene owner, ciclo de vida, permisos, volumen o integraciones que ameriten autonomía. La frontera de responsabilidad no obliga a una base de datos o servicio independiente [05 §7 y §9].

## 5. Matriz C — Reglas específicas de dominio

Estas reglas **no** se reutilizan como una implementación genérica. Se reutiliza, como máximo, la forma técnica de registrar evidencia, versión, excepción y referencia.

| ID | Contexto | Regla/invariante | Dependencias | No reutilizar como | Candidato de microapp de dominio | Evidencia/tipo |
|---|---|---|---|---|---|---|
| C-01 | CRM | Una actividad completada, oportunidad ganada o cliente creado no prueba pedido, crédito, pago ni entrega | Criterio comercial, relación persona–cuenta, aceptación explícita | Evento universal `Completed` o `Won` que cree una venta | **CRM Comercial** | [04 §H/J/N]; patrón de dominio |
| C-02 | CRM | Persona, organización/cuenta, relación persona–cuenta y cliente transaccional son conceptos separados | Identidad legal, vigencia, sucursal y política de duplicados | Agregado `Customer` compartido por CRM, OMS y ERP | **Relaciones e Identidad Comercial** | [04 §D2, §F; 05 §3]; patrón de dominio; provider practices F18/M20 no son estándar |
| C-03 | OMS | Pedido, línea, hold, promesa, asignación, cumplimiento, entrega lógica y devolución evolucionan en dimensiones separadas | Catálogo, precio, crédito, disponibilidad, WMS, transporte y ERP | Estado único `completado`, o `entrega` inferida por picking | **Gestor de Pedidos** | [03 §D1, §I/J; 05 §4.2]; patrón de dominio; prácticas O01/O04/M11 son de proveedor |
| C-04 | OMS | Cambio/cancelación depende de etapa y puede requerir compensación; despachar no se deshace editando el pedido | Estado físico, fiscalidad, política de devolución | CRUD de edición libre después de pick/ship/invoice | **Cambios y Remanentes** | [03 §D2, §J/K; O02/O04]; práctica de proveedor respaldando regla de dominio propuesta |
| C-05 | OMS | Faltante, backorder, sustitución, split y cierre de remanente son decisiones comerciales distintas del short pick físico | Política de promesa, stock, cliente, compras y autorización | Automatizar compra o sustitución ante cualquier faltante | **Promesa y Excepciones OMS** | [03 §D3, §N; 05 §5.2]; patrón de dominio |
| C-06 | WMS | Solo una confirmación física válida cambia el hecho de inventario; una reserva, tarea o demanda no es stock confirmado | Producto/UOM, ubicación, lote/serie, saldo, concurrencia y dispositivo | `Reserve = Stock`, o `Pick List = Dispatch` | **Inventario Físico/Warehouse Work** | [02 §4, §9, §10, §14; 05 §4.1]; patrón de dominio; F13/F14/M05 son prácticas de proveedor |
| C-07 | WMS | Recepción, putaway, disponibilidad, picking, packing, staging y despacho tienen evidencia y ciclos propios | Layout, estados de stock, unidad logística, calidad y transporte | Estado global `Received`/`Delivered` compartido con OMS/ERP | **Inbound / Outbound WMS** | [02 §4, §9, §10; 05 §3]; patrón de dominio; SAP/Microsoft son evidencia de proveedor |
| C-08 | WMS | Conteo registra evidencia y diferencia; ajuste requiere revisión/aprobación según política; no se edita el saldo | Umbral, rol, producto, ubicación y motivo | Importar conteo como verdad sin revisión o permitir edición de saldo | **Inventory Control** | [02 §4.2, §10, §11, §14; M07/S04]; práctica de proveedor + patrón de dominio |
| C-09 | ERP | Orden, recepción, factura, pago, aplicación y conciliación son hechos distintos; no pagar más que saldo ni confundir extracto con pago | Cuenta, tercero, moneda, periodo, documentos y política de matching | `Order → Paid` como pipeline universal o conciliación automática por importe | **Compras/Obligaciones/Pagos** | [01 §D1/D3, §G/H/J; 05 §5.2]; proveedor F01–F06/M01/O01 respaldan capacidades concretas |
| C-10 | ERP | Caja física, pago electrónico, aplicación de pago, conciliación bancaria y asiento contable son ciclos separados | Medio, cuenta, sesión, extracto, evidencia y política contable | Un `movement` monetario genérico o una captura de transferencia como pago confirmado | **Caja y Pagos** | [01 §D2/D3, §I/J/N; 05 §3]; patrón de dominio |
| C-11 | ERP/WMS | Valoración, costo, deterioro y reconocimiento contable pertenecen al contexto financiero; el saldo operativo físico es evidencia de entrada | Política contable, IAS 2, plan de cuentas, periodo y cierre | Hacer que WMS determine costo, deterioro o ingreso | **Ledger/Accounting Adapter** | [01 §H/L/N; IAS 2/IFRS Framework]; estándar IFRS + regla local pendiente |
| C-12 | OMS/ERP | Reconocimiento de ingreso y obligación depende del contrato y política contable; entrega, factura y cobro no son sinónimos | IFRS 15/NIIF aplicable, contrato, obligaciones de desempeño, impuestos | Facturar o reconocer ingreso solo porque una línea fue entregada | **Revenue/Finance Boundary** | [03 §D1/L; 01 §H/L; IFRS 15]; estándar IFRS + aplicación colombiana pendiente |

## 6. Matriz D — Configuración de empresa

La configuración es dato gobernado, no una “regla universal”. Debe tener owner, ámbito, vigencia, versión, motivo de cambio y efecto de compatibilidad.

| ID | Parámetro/configuración | Ámbito mínimo | Dependencias | Riesgo si se universaliza | Responsable/candidato | Evidencia |
|---|---|---|---|---|---|---|
| D-01 | Empresa legal, sede, propietario de stock, tercero de facturación y dimensiones | Empresa/sede/almacén | Identidad, contabilidad y multiempresa | Mezclar inventario de clientes o cuentas entre sedes | **References + ERP policy** | [01 §F/M; 02 §2; 05 §4.1]; pendiente HOLAMIGO |
| D-02 | Roles, segregación, aprobadores, delegaciones y umbrales | Empresa/proceso/valor/riesgo | IAM, workflow, auditoría | Cajero aprueba su propia diferencia; contador edita evidencia | **Approvals & Access policy** | [01 §C/J/M; 02 §3; 04 §C/J]; patrón + configuración |
| D-03 | Estados, transiciones y cierre de remanente | Tipo de documento/contexto | Política local y autoridad del hecho | Reutilizar `Draft`, `Paid`, `Closed`, `Cancelled` entre dominios | **Cada microapp** | [05 §4.2; 01 §I; 03 §I; 04 §I]; práctica de proveedores no estándar |
| D-04 | UOM, precisión, lotes, series, vencimientos y estados de disponibilidad | Producto/almacén/proceso | Catálogo, calidad, WMS y contabilidad | Sobreasignar, truncar cantidades o liberar cuarentena | **WMS Configuration** | [02 §10/§13; GS1 GENSPECS]; configuración + estándar de identificación externo |
| D-05 | FIFO/FEFO, directivas de ubicación, reposición, olas, clusters y packing | Almacén/zona/proceso | Layout, stock elegible, prioridad y dispositivos | Copiar la estrategia de Dynamics/ERPNext a otra operación | **Warehouse Policy** | [02 §4/§10/§13; M08/M09]; práctica de proveedor + configuración |
| D-06 | Tolerancias de matching, compras sin orden/recepción, aprobación de diferencias | Empresa/proveedor/artículo/importe | Compras, cuentas por pagar, recepción y política contable | Autorizar pago excesivo por una tolerancia genérica | **Procure-to-Pay Policy** | [01 §D1/J/M; M01/O01/F09]; proveedor + configuración/pending |
| D-07 | Medios de pago, sesión de caja, cierre ciego, base y tratamiento de diferencias | Sede/caja/turno/medio | POS, banco, responsables y política de efectivo | Confundir turno, terminal, cajón y persona | **Cash Operations** | [01 §D2/I/M/N; E07/E12/M03]; proveedor + configuración |
| D-08 | Promesa, reservas, backorder, sustitución, split, holds y SLA | Canal/cliente/producto/sede | OMS, inventario, crédito, transporte | Tratar disponibilidad o promesa como verdad física | **OMS Policy** | [03 §D3/M/N; O06/O10]; patrón + configuración |
| D-09 | Etapas, criterios de calificación, cadencias, territorio, no-contactar y próxima acción | Equipo/cartera/canal | CRM, privacidad, consentimiento y campañas | Cerrar oportunidad automáticamente o contactar sin finalidad | **CRM Policy** | [04 §D3/E/J/M/N; F23/M17/S10]; proveedor + pendiente legal |
| D-10 | Plan de cuentas, periodos, moneda, impuestos, valoración y política de reconocimiento | Empresa/periodo/moneda | NIIF/NIIF para PYMES aplicable, jurisdicción y contador | Presentar una configuración de ERP como cumplimiento colombiano | **Accounting Configuration** | [01 §M; 05 §9; IFRS Framework/IAS 2/IFRS 9/15]; estándar IFRS + pendiente local |
| D-11 | Retención, conservación, exportación, anonimización y acceso histórico | Tipo de dato/empresa/jurisdicción | Legal, privacidad, auditoría, backup y seguridad | Borrar hechos para “cumplir privacidad” sin preservar obligaciones o evidencia | **Retention & Evidence Policy** | [04 §G/J/N; 05 §9; ISO 19011/27002]; pendiente legal y empresarial |
| D-12 | Métricas, definiciones, ventanas, moneda, calendario y niveles de agregación | Indicador/proceso/empresa | APQC PCF, read models y ownership de datos | Copiar KPI de proveedor como métrica de negocio | **Performance & Reporting** | APQC PCF 8.0; marco oficial + configuración HOLAMIGO |

## 7. Matriz E — Integraciones externas

| ID | Integración | Hecho/contrato que puede aportar | Anti-corruption boundary | Riesgo | Microapp/adapter candidato | Evidencia/estado |
|---|---|---|---|---|---|---|
| E-01 | GS1: GTIN, GLN, SSCC, lote/serie, GPC y EPCIS | Identificación de artículo, parte, ubicación, unidad logística y eventos de visibilidad | Mapear GS1 a referencias internas; validar owner, contexto y estado local | Tratar GTIN/GLN/SSCC como modelo completo o EPCIS como stock ledger | **GS1 Adapter / Traceability** | Estándares oficiales GS1; versión GENSPECS a fijar, EPCIS 2.0.1 listada |
| E-02 | Banco y extractos | Línea de extracto, fecha valor, referencia, cargo/interés y estado externo | Conciliación local que explica correspondencia; no crear pago por cada línea | Pago duplicado, falsa coincidencia o atribución incorrecta | **Bank Reconciliation Adapter** | [01 §D3/G/J; F05/M02/O02]; prácticas de proveedor + contrato bancario pendiente |
| E-03 | Proveedor de pagos | Resultado de autorización/captura/reverso y referencia externa | Estado local `reportado/verificado/conciliado` con idempotencia | Confundir webhook, comprobante o screenshot con liquidación bancaria | **Payments Adapter** | [01 §I/K/N; F03/F04]; integración externa + política pendiente |
| E-04 | DIAN/facturación electrónica y autoridad fiscal aplicable | Documento/estado fiscal conforme al contrato y normativa vigente | Adapter fiscal separado; ERP mantiene referencia y resultado, no inventa aceptación | Afirmar cumplimiento sin normativa/ambiente/versión; editar factura emitida | **Fiscal Adapter** | [01 §G/L/M; 03 §K; 05 §9]; **pendiente** normativa y validación local |
| E-05 | Transporte/TMS/operador de última milla | Guía, ruta, intento, POD, rechazo, entrega o incidente | OMS compone avance; WMS conserva despacho físico; operador conserva prueba | Marcar entrega por despacho o por mensaje fuera de orden | **Delivery/Transport Adapter** | [03 §C/D4/G/L/K; 05 §3]; integración externa/pending |
| E-06 | ERP/WMS/OMS/CRM de terceros | Documentos, cantidades y estados según contrato del producto | Mapeo explícito de semántica y versionado; nunca copiar enums sin traducción | Acoplar HOLAMIGO al proveedor o convertir proveedor en estándar | **Provider Adapter Layer** | F01–F24, M01–M23, O01–O09, S01–S10; prácticas de proveedor |
| E-07 | Correo, calendario, mensajería y portal B2B | Actividad, notificación, aceptación o solicitud según evidencia | Registrar origen, consentimiento, timestamp y qué constituye aceptación | Confundir mensaje o actividad con pedido firme | **Channel Gateway** | [03 §N; 04 §D1/D3/L/N]; integración + pendiente de política |
| E-08 | Identidad externa, firma y almacenamiento de evidencias | Identidad verificada, firma, documento, hash o estado de custodia | Validar nivel de confianza, finalidad y autoridad legal | Llamar firma digital a una imagen o adjunto sin validación | **Evidence/Trust Adapter** | [01 §G/N; 04 §G/J; NIST AU-10; ISO 19011]; pendiente jurídica |

## 8. No reutilizables como modelo común

| Elemento tentador | Por qué no se reutiliza | Qué sí se comparte |
|---|---|---|
| Mega-agregado `Customer/Party` | CRM necesita relación e historial; OMS snapshot y compromiso; ERP tercero/obligación; WMS propietario/destino. | ID, referencias, snapshots versionados y ownership. |
| Mega-agregado `Product` | CRM muestra interés; OMS vende una unidad/precio; WMS mueve SKU/UOM/lote/serie; ERP imputa costo/impuesto. | Identidad de producto/UOM y mapeos, con políticas locales. |
| Enum universal de estados | `Closed` puede ser oportunidad, remanente, tarea, sesión o periodo; las transiciones tienen efectos distintos. | Read model explícito con estados locales. |
| `Movement` genérico | Movimiento de caja, pago, stock y actividad tienen invariantes y evidencias diferentes. | Lineage, actor, origen y correlación; no la misma regla de signo/origen-destino. |
| `Approval` genérico que decide todo | Aprobar una diferencia de conteo no equivale a liberar crédito, pagar una factura o aceptar una devolución. | Motor de decisión/evidencia; la política permanece en el contexto. |
| `Reservation = available` | OMS compromete demanda; WMS reserva stock elegible; ERP puede comprometer presupuesto. | Referencias entre reserva y hecho, nunca equivalencia automática. |
| `Delivery = invoice = payment` | Preparación, despacho, recepción, facturación y cobro pueden ser parciales y asíncronos. | Document lineage y eventos confirmados por el dueño. |
| Código GTIN/GLN/SSCC como ID interno único | GS1 identifica clases/partes/unidades logísticas en un ecosistema; no resuelve versionado interno, propiedad ni política. | Mapeo externo, validación y trazabilidad GS1. |
| Códigos APQC como entidades o workflows | PCF clasifica procesos y facilita comparación; no define agregados, permisos ni transacciones. | Taxonomía, nombres de procesos y métricas trazables. |
| Pantallas, estados y nombres de ERPNext/Dynamics/Oracle/SAP | Son prácticas de proveedor, edición y configuración concretas. | Casos límite, referencias y adapters aislados. |
| “Auditoría” entendida solo como log | Auditoría necesita criterio, evidencia, competencia, alcance, independencia y retención; un log es solo una fuente. | Audit trail, evidencia tipada, controles y programa de auditoría. |

## 9. Candidatos a microapps y trade-offs

| Prioridad | Candidato | Tipo | Autoridad | Reutiliza | No debe apropiarse de | Trade-off |
|---:|---|---|---|---|---|---|
| 1 | **Identity & References** | B + D | Referencias estables y snapshots | A-01, B-01, E-01 | Política completa de CRM, precio, stock o contabilidad | Reduce duplicados; riesgo de mega-maestro si absorbe invariantes. |
| 2 | **Audit & Evidence** | A + B | Integridad, lineage y consulta independiente | A-05/A-09, B-04/B-06/B-09 | Decidir si el hecho de negocio es válido | Centraliza trazabilidad; exige retención, privacidad y costos de almacenamiento. |
| 3 | **Approvals & Exception Desk** | B + D | Casos, decisiones, motivos y escalamiento | B-02/B-03/B-07 | La regla que habilita factura, ajuste, entrega o devolución | Visibilidad transversal; riesgo de política genérica débil. |
| 4 | **Integration Gateway** | A + B + E | Mensajes, contratos, reintentos y DLQ | A-02/A-06, B-05, E-02–E-07 | Convertirse en sistema de registro | Aísla terceros; agrega consistencia eventual y operación. |
| 5 | **CRM Comercial** | C + D | Relaciones, oportunidades y actividades | B-07, B-08 | Pedido, stock, saldo y pago | Mejor foco comercial; requiere identidad y privacidad. |
| 6 | **Gestor de Pedidos/Promesa** | C + D | Pedido, línea, hold, cambio, remanente | B-06/B-07/B-08 | Confirmar pick, factura, pago o entrega no probada | Visibilidad omnicanal; alta coordinación con WMS, ERP y transporte. |
| 7 | **WMS físico** | C + D | Saldo operativo, tareas y confirmaciones físicas | A-02/A-03, B-03/B-04 | Precio, promesa, impuesto o costo contable | Necesita concurrencia y dispositivos; no debe convertirse en OMS. |
| 8 | **Caja/Pagos/Obligaciones** | C + D + E | Sesión, movimiento monetario, factura, aplicación y conciliación según alcance | A-05/A-07, B-04/B-06, E-02/E-03 | Recepción física, stock o relación comercial | Reduce errores monetarios; exige control contable/fiscal y segregación. |
| 9 | **Read Models** | B | Proyecciones de consulta | B-08, contratos de A/B | Escribir en agregados fuente | Buen rendimiento y vista compuesta; tolera latencia y reconstrucción. |

**Alternativas de despliegue:**

- **Monolito modular primero:** menor costo operacional y transacciones locales más simples; exige disciplina de bounded contexts y contratos para no formar un CRUD acoplado.
- **Microservicios desde el inicio:** mayor aislamiento y autonomía potencial; aumenta consistencia eventual, observabilidad, contratos y soporte operativo antes de validar volumen/equipos.
- **Opción recomendada:** modelar y auditar límites primero; extraer solo los candidatos con presión real de autonomía, integración, escala o riesgo. Es coherente con la advertencia de Fase 1: microapp y bounded context no son equivalentes 1:1 [05 §7 y §9].

## 10. Escenario crítico de validación

Una distribuidora registra en CRM una recompra; OMS acepta 15 cajas y promete 10 hoy/5 mañana; WMS confirma despacho de 10 y reporta short pick de 5; ERP factura 10 y aplica un pago parcial; el cliente devuelve 1 caja dañada.

La matriz considera correcto conservar simultáneamente: actividad y aceptación CRM; snapshot de condiciones; pedido y cambio OMS; demanda liberada; 10 unidades físicamente confirmadas; faltante/remanente; factura parcial; pago aplicado; devolución autorizada; recepción/inspección de retorno; evidencia y correlación. No se acepta resolver el caso con un único estado, actualizar stock desde CRM ni inferir pago desde la entrega [05 §8; 01 §3; 02 §14; 03 §3; 04 §235–244].

## 11. Dependencias y pendientes de decisión

1. **Primero:** owner de empresa, sede, producto/UOM, contraparte y stock multiempresa.
2. **Después:** política de IDs externos, GS1, versiones de contratos, operación offline y orden eventual.
3. **Luego:** reglas de crédito, tolerancias, backorder, sustitución, split, devolución, matching, caja y pagos reportados/verificados/conciliados.
4. **En paralelo:** aplicación contable local de IFRS/NIIF, DIAN/factura electrónica, retenciones, firma, privacidad, conservación y evidencias.
5. **Antes de comprometer proveedores:** edición/licencia real de ERPNext, Dynamics, Oracle y SAP; pruebas de integración y comportamiento de excepciones.
6. **Antes de llamar “auditado”:** alcance, criterio, owner, independencia, retención, acceso y evidencia de auditoría según política aprobada.

## 12. Referencias reutilizadas con precisión

### Documentos base de Fase 1

- [`01-ERP.md`](../research/01-ERP.md): §D–§N para separar compra, recepción, factura, pago, caja, conciliación y lógica propia.
- [`02-WMS.md`](../research/02-WMS.md): §4–§14 para recepción/putaway, conteos, picking, packing, estados, idempotencia, corrección compensatoria y frontera WMS.
- [`03-OMS.md`](../research/03-OMS.md): §D–§N para promesa, holds, cambios, parcialidades, devoluciones, estados independientes y límites OMS.
- [`04-CRM.md`](../research/04-CRM.md): §D–§N para persona/cuenta, actividades, oportunidades, consentimiento, historial y puente CRM–OMS–ERP.
- [`05-COMPARATIVE-ANALYSIS.md`](../research/05-COMPARATIVE-ANALYSIS.md): §2–§9 para patrones compartidos, similitudes aparentes, bounded contexts, validaciones, microapps y trade-offs.
- [`06-SOURCES.md`](../research/06-SOURCES.md): F01–F24, M01–M23, O01–O09, S01–S10 y A01–A06. Es el índice consolidado; las fuentes de proveedor son evidencia de producto, no estándares universales.

### Fuentes primarias/oficiales de Fase 2

1. [APQC PCF — Process Frameworks](https://www.apqc.org/process-frameworks) y [PCF FAQ](https://www.apqc.org/process-frameworks/pcf-faqs).
2. [GS1 Standards Repository](https://ref.gs1.org/standards/), [General Specifications](https://ref.gs1.org/standards/genspecs/), [EPCIS archive](https://ref.gs1.org/standards/epcis/archive), [GS1 System Architecture](https://ref.gs1.org/architecture/system-architecture/).
3. [OMG BPMN 2.0.2 specification](https://www.omg.org/spec/BPMN/), [normative PDF](https://www.omg.org/spec/BPMN/2.0.2/PDF).
4. [ISO 9001](https://www.iso.org/standard/9001?browse=ics), [ISO 19011](https://www.iso.org/standard/19011), [ISO/IEC 27001](https://www.iso.org/standard/27001), [ISO/IEC 27002](https://www.iso.org/standard/75652.html).
5. [NIST SP 800-53 Rev. 5](https://csrc.nist.gov/pubs/sp/800/53/r5/upd1/final) y [descargas/control catalog](https://csrc.nist.gov/projects/risk-management/sp800-53-controls/downloads).
6. [IFRS Conceptual Framework](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/), [IAS 2](https://www.ifrs.org/issued-standards/list-of-standards/ias-2-inventories/), [IFRS 9](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-9-financial-instruments/) e [IFRS 15](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-15-revenue-from-contracts-with-customers/).

**Conclusión:** HOLAMIGO debe reutilizar infraestructura, referencias, evidencia, contratos e instrumentos de trabajo; debe mantener locales las invariantes de CRM, OMS, WMS y ERP; y debe aislar proveedores, normas fiscales, bancos, transporte y GS1 detrás de integraciones versionadas. Un patrón comercial puede inspirar una decisión, pero no se presenta como estándar oficial.
