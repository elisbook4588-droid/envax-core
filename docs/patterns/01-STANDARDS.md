# HOLAMIGO CORE · Fase 2 · 01 — Estándares y patrones

**Corte de verificación:** 2026-11-03. **Alcance:** ERP, WMS, OMS, CRM y sus contratos de integración. **Naturaleza:** marco de referencia y decisiones de modelado; no es especificación de Laravel, interfaces, tablas ni despliegue.

## 0. Cómo leer este documento

Este documento parte de la Fase 1 y **no la repite**. Se reutilizan sus límites de dominio, escenarios y fuentes:

- [01-ERP.md](../research/01-ERP.md): separa orden, recepción, factura, pago, caja y conciliación; ver §D, §G–§N.
- [02-WMS.md](../research/02-WMS.md): separa recepción, putaway, saldo físico, picking, packing, conteo y despacho; ver §4, §7–§14.
- [03-OMS.md](../research/03-OMS.md): separa pedido, línea, hold, promesa, cumplimiento, devolución y estado financiero referenciado; ver §D, §F–§N.
- [04-CRM.md](../research/04-CRM.md): separa persona, organización, cliente, oportunidad, actividad e historial; ver §D, §F–§N.
- [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md): establece los límites entre contextos, hechos confirmados, idempotencia, trazabilidad y estados locales; ver §2–§5.
- [06-SOURCES.md](../research/06-SOURCES.md): índice de las fuentes de proveedor usadas en Fase 1.

### Leyenda obligatoria

**Clasificación de aplicabilidad HOLAMIGO:**

- **A — Infraestructura universal:** soporte transversal para identidad, intercambio, seguridad, auditoría o modelado. “Universal” significa reutilizable como infraestructura; no significa obligatorio por ley en todo contexto.
- **B — Capacidad empresarial reutilizable:** capacidad que puede compartirse entre procesos, pero que necesita objetivos, responsables y políticas de empresa.
- **C — Regla específica de dominio:** restricción semántica de finanzas, inventario, pedidos, relaciones comerciales o de una integración de dominio.
- **D — Configuración de empresa:** decisión local sobre roles, tolerancias, estados, políticas, calendarios, retención, umbrales o adopción.
- **E — Integración externa:** requisito o contrato de DIAN, banco, transportista, socio comercial, proveedor o registro externo.

**Naturaleza de la evidencia:**

- **[OFICIAL]** estándar o especificación publicada por su organismo responsable.
- **[FRAMEWORK]** marco o taxonomía que ordena lenguaje y procesos; no prescribe un modelo operativo.
- **[PROVEEDOR]** práctica/capacidad documentada por ERPNext, Microsoft Dynamics, Oracle o SAP; no es estándar universal.
- **[PATRÓN]** decisión arquitectónica o de modelado propuesta para HOLAMIGO; no es una norma externa.
- **[PENDIENTE]** requiere política, entrevista, revisión legal, contrato, edición concreta o prueba.

Una fuente de proveedor puede ilustrar un caso límite, pero **nunca se convierte en estándar por aparecer en varios productos**. Las fuentes de Fase 1 se conservan como evidencia [PROVEEDOR] y no como autoridad normativa.

## 1. Conclusiones ejecutivas

1. **Los estándares normalizan perspectivas distintas.** APQC ordena procesos; BPMN representa procesos; GS1 identifica y comparte hechos de la cadena; ISO 9001 gobierna calidad; IFRS regula información financiera; ISO/IEC 27001 y NIST orientan seguridad y control. Ninguno define por sí solo las tablas, microapps o estados de HOLAMIGO.
2. **La unidad correcta de reutilización es el contrato y la evidencia, no el mega-agregado.** La Fase 1 ya encontró que `pedido`, `recepción`, `factura`, `pago`, `actividad`, `reserva`, `stock` y `entrega` tienen autoridades distintas ([05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §3–§5).
3. **Los hechos operativos no se convierten automáticamente en hechos financieros.** Una entrega no prueba por sí sola el ingreso contable; un pago reportado no prueba conciliación bancaria; un picking no prueba despacho. La política contable, fiscal y contractual queda fuera de una inferencia técnica.
4. **Las versiones importan.** Este corte verifica las ediciones oficiales indicadas en §2. Si la evaluación cambia de fecha, proveedor, jurisdicción o licencia, se debe volver a verificar.

## 2. Estándares y marcos aplicables

| ID | Versión verificada al corte | Naturaleza | Clasificación | Aplica principalmente a | Normaliza | **No** normaliza | Referencia oficial directa |
|---|---|---|---|---|---|---|---|
| S01 | APQC PCF Cross-Industry **8.0** | [FRAMEWORK] | **B** | Los cuatro | Lenguaje, jerarquía e inventario de procesos; APQC diferencia proceso de capacidad | Entidades, permisos, estados, controles contables, arquitectura o ejecución | [APQC PCF FAQ](https://www.apqc.org/process-frameworks/pcf-faqs), [PCF](https://www.apqc.org/process-frameworks) |
| S02 | GS1 General Specifications **26.0.0**; GLN Allocation Rules **3.0.2**; EPCIS **2.0.1** + CBV **2.0.0** | [OFICIAL] | **A/E** | WMS/OMS, y ERP/CRM cuando haya socios GS1 | Claves de identificación, atributos, códigos, partes/ubicaciones y eventos de visibilidad | Precio, valoración, promesa, autorización de compra, flujo de devolución, ley fiscal o stock interno | [GS1 Standards Repository](https://ref.gs1.org/standards/), [General Specifications 26.0](https://ref.gs1.org/standards/genspecs/26.0.0/), [GLN Rules 3.0.2](https://ref.gs1.org/standards/gln-allocation/3.0.2/), [EPCIS 2.0.1](https://ref.gs1.org/standards/epcis/2.0.1/), [CBV 2.0.0](https://ref.gs1.org/standards/cbv/2.0.0/) |
| S03 | BPMN **2.0.2**, formal, enero de 2014 | [OFICIAL] | **A** | Los cuatro | Notación, semántica de procesos e intercambio de definiciones BPMN | El dominio, la política de aprobación, el modelo de datos, la infraestructura o la automatización concreta | [OMG BPMN specification](https://www.omg.org/spec/BPMN/), [normative PDF](https://www.omg.org/spec/BPMN/2.0.2/PDF) |
| S04 | ISO 9001 **2026**, edición 6, actual al corte | [OFICIAL] | **B** | Los cuatro | Sistema de gestión de calidad, contexto, procesos, riesgos/oportunidades, información documentada, evaluación y mejora | Un flujo ERP/WMS/OMS/CRM, un catálogo de campos, una pantalla, una certificación automática o un KPI universal | [ISO 9001:2026](https://www.iso.org/standard/9001?browse=ics), [ISO transition explainer](https://www.iso.org/quality-management/iso-9001-2026) |
| S05 | ISO 19011 **2026**, edición 4, publicada en mayo de 2026 | [OFICIAL] | **B** | Auditoría transversal | Principios, programa, realización y competencia de auditorías de sistemas de gestión | Un esquema de logs, una certificación, un control fiscal o una regla de negocio; no es certificable por sí sola | [ISO 19011:2026](https://www.iso.org/standard/19011) |
| S06 | Conceptual Framework **2018**; IFRS 15; IAS 2; IAS 8 con cambios relacionados a IFRS 18 | [OFICIAL] | **C** | ERP; interfaces con WMS/OMS | Conceptos de reconocimiento/medición/presentación, ingreso, inventario, políticas, estimaciones y errores | La ley colombiana, el plan de cuentas de una empresa, el momento operativo de picking/entrega o la configuración de un proveedor | [IFRS Conceptual Framework](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/), [IFRS 15](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-15-revenue-from-contracts-with-customers/), [IAS 2](https://www.ifrs.org/issued-standards/list-of-standards/ias-2-inventories/), [IAS 8](https://www.ifrs.org/issued-standards/list-of-standards/ias-8-basis-of-preparation-of-financial-statements/) |
| S07 | ISO/IEC 27001 **2022** + Amd 1:2024; ISO/IEC 27002 **2022** | [OFICIAL] | **A** | Los cuatro y sus integraciones | ISMS, gestión de riesgo y catálogo de controles/guía de seguridad | Cumplimiento automático, arquitectura obligatoria, nivel de riesgo de una empresa o certificación del software | [ISO/IEC 27001:2022](https://www.iso.org/standard/27001), [Amd 1:2024](https://www.iso.org/standard/88435.html), [ISO/IEC 27002:2022](https://www.iso.org/standard/75652.html) |
| S08 | NIST CSF **2.0** (2024); SP 800-53 Release **5.2.0** (2025) | [FRAMEWORK]/[OFICIAL] | **A** | Seguridad, privacidad, auditoría y proveedores | Resultados de riesgo, perfiles, funciones y controles/assessment de seguridad y privacidad | Norma legal colombiana, certificación ISO, baseline obligatorio para una pyme o equivalencia uno-a-uno entre marcos | [NIST CSF 2.0](https://www.nist.gov/publications/nist-cybersecurity-framework-csf-20), [SP 800-53 release 5.2.0](https://csrc.nist.gov/News/2025/nist-releases-revision-to-sp-800-53-controls) |
| S09 | OWASP ASVS **5.0.0**, publicado el 30 de mayo de 2025 | [PATRÓN]/estándar comunitario | **A** | Aplicaciones web, APIs y portales de los cuatro | Requisitos verificables de seguridad de aplicación y una base para pruebas/contratos | ISO, regulación, modelo de amenaza completo, seguridad operacional o garantía de ausencia de vulnerabilidades | [OWASP ASVS 5.0.0](https://asvs.owasp.org/) |
| S10 | Sistema de facturación electrónica DIAN: normativa oficial vigente a validar; la página oficial lista Resolución 000202 de 2025 y compilación posterior | [OFICIAL]/jurisdiccional | **E** | ERP y referencias OMS/CRM/WMS | Intercambio, validación, entrega, notas y documentos electrónicos conforme a la jurisdicción | Reglas universales de ERP, reconocimiento IFRS, diseño de WMS o una política de empresa | [DIAN — Normatividad SFE](https://micrositios.dian.gov.co/sistema-de-facturacion-electronica/normatividad/), [DIAN — sistema SFE](https://www.dian.gov.co/impuestos/Paginas/Sistema-de-Factura-Electronica/Sistema-de-Factura-Electronica.aspx) |

### Nota de versiones críticas

- La fuente oficial de APQC declara **PCF 8.0** como última versión y aclara que el PCF es una taxonomía/inventario de procesos, no la forma de ejecutarlos.
- La fuente oficial de ISO reporta que **ISO 9001:2026 reemplaza ISO 9001:2015**. No se debe escribir una guía nueva tomando 2015 como edición actual; la transición de una organización existente se debe tratar con su organismo certificador.
- La fuente oficial de ISO reporta **ISO 19011:2026** como publicada y retira 2018. La guía sirve para auditar sistemas de gestión, pero no conduce por sí misma a certificación.
- GS1 publica sus versiones en un repositorio normativo; el enlace sin versión es mutable y el enlace versionado es el que debe quedar en decisiones reproducibles. Para EPCIS, el archivo oficial indica que **2.0.1** es la versión más reciente publicada en julio de 2025, mientras que CBV permanece en **2.0.0**.

## 3. Aplicabilidad por contexto

| Marco | ERP | WMS | OMS | CRM | Límite de aplicación |
|---|---|---|---|---|---|
| APQC PCF 8.0 | Clasificar compras, finanzas, order-to-cash | Clasificar inbound, inventario y fulfillment | Clasificar order-to-fulfillment y devoluciones | Clasificar market/sell y servicio | Se adapta como mapa de procesos; no crea bounded contexts ni exige una microapp por proceso. |
| GS1 | Identificar partes, documentos y unidades cuando lo requiera el ecosistema | Identificar GTIN/GLN/SSCC, lotes y visibilidad de movimientos si se adopta | Referenciar ítems, ubicaciones, envíos y eventos | Identificar organizaciones/contactos solo cuando el proceso comercial lo justifique | Adopción por socio, sector, contrato o regulación; no todo cliente necesita el mismo conjunto de claves. |
| BPMN 2.0.2 | Modelar procure-to-pay, caja, conciliación | Modelar recepción, conteo, picking y excepciones | Modelar holds, parciales, cambios y devoluciones | Modelar calificación, oportunidad y seguimiento | El diagrama no es la verdad transaccional ni reemplaza invariantes locales. |
| ISO 9001:2026 | Evidencia de procesos, requisitos, no conformidades y mejora | Trazabilidad de recepción, conteos, daños y acciones | Evidencia de compromiso, cambios, reclamos y satisfacción | Evidencia de contacto, compromisos, quejas y mejora | Requiere alcance y objetivos de la organización; no obliga a certificarse. |
| ISO 19011:2026 | Auditar controles financieros y operativos definidos | Auditar trazabilidad y control de inventario | Auditar cambios, excepciones y servicio | Auditar calidad de datos, consentimiento y seguimiento | Define guía de auditoría; no define la política que el auditor debe usar como criterio. |
| IFRS/IASB | Reconocimiento, medición, presentación y corrección contable | Aporta hechos/costos; no decide por sí solo valoración final | Aporta contrato, transferencia y evidencia de cumplimiento | Solo referencia comercial; no es libro mayor | Aplicación depende de entidad, marco adoptado y jurisdicción. |
| ISO/IEC 27001/27002 + NIST | Acceso, segregación, registros, continuidad y terceros | Dispositivos, usuarios, escaneos, ubicaciones y disponibilidad | APIs, estados, reintentos, datos de cliente y fraude | PII, consentimiento, acceso por equipo y actividad | Elegir controles por riesgo y alcance; una lista de controles no prueba implementación. |
| OWASP ASVS 5.0.0 | Portal, APIs y backoffice financiero | App móvil, dispositivos y APIs WMS | Checkout/portal, APIs y webhooks | Portal, formularios, APIs y timeline | Es verificación de seguridad de aplicación, no certificación legal ni sustituto del ISMS. |
| DIAN/SFE | Dueño de factura, notas, validación y documentos electrónicos | Proporciona cantidades/evidencia referenciable | Consume estado fiscal sin fabricar factura | Referencia documento fiscal sin editarlo | Integración jurisdiccional: validar obligados, anexos, entrega, rechazo, conservación y cambios vigentes. |

## 4. Reglas de dominio que deben conservarse

Estas reglas provienen de la Fase 1 y se refinan con los marcos anteriores; **no** se presentan como texto literal de un estándar.

| Hallazgo | Clasificación | Tipo de decisión | Aplicación | Regla de diseño | Lo que no autoriza |
|---|---:|---|---|---|---|
| Compromiso, recepción, factura y pago son hechos distintos | **C** | [PATRÓN] + regla de dominio | ERP/WMS/OMS | Cada hecho tiene autoridad, evidencia y ciclo propios; se enlazan por referencias | Inferir pago por entrega o deuda por una orden sin política contable |
| Reserva/asignación no es stock físico confirmado | **C** | [PATRÓN] | OMS/WMS | La reserva expresa intención o compromiso; el saldo físico cambia por confirmación WMS | Prometer una cantidad como disponible porque existe una reserva |
| Picking no es despacho; despacho no es prueba de entrega | **C** | [PATRÓN] | WMS/OMS/TMS | Publicar eventos separados y conservar cantidades/evidencia por etapa | Marcar `entregado` por la creación de una tarea |
| Una oportunidad/actividad no es pedido ni pago | **C** | [PATRÓN] | CRM/OMS/ERP | CRM guarda relación, intención e historial; OMS/ERP gobiernan transacción y saldo | Convertir automáticamente una oportunidad ganada en pedido firme |
| Estados son locales y pueden evolucionar en paralelo | **B** | [PATRÓN] | Los cuatro | Mantener ejes de pedido, línea, recepción, tarea, factura, pago y devolución; una vista compuesta es lectura | Un enum universal `completed`, `closed` o `paid` |
| Documento confirmado se corrige compensatoriamente | **B/C** | [PATRÓN] + [OFICIAL] de referencia | WMS/ERP/OMS | Conservar original, motivo, actor, tiempo y corrección; aplicar reglas fiscales/contables específicas | Borrar o editar silenciosamente una recepción, factura o hecho auditado |
| Excepción es trabajo explícito | **B** | [PATRÓN] | Los cuatro | Tipo, dueño, severidad, evidencia, decisión, vencimiento y resolución | Aprobar automáticamente por coincidencia de cantidad o importe |
| Mensaje repetido no duplica un hecho | **A** | [PATRÓN] | Integraciones | Correlación, clave externa, idempotencia, reintento, rechazo y dead-letter visibles | Usar una clave genérica sin decidir ventana, dueño y semántica |

### Decisión de límites

La Fase 1 propone `RelacionesComerciales`, `PedidosComerciales`, `InventarioFisico/WMS`, `FinanzasOperativas`, `Identidad/Referencias` e `Integracion/Auditoria` como contextos candidatos ([05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §4). Esto es un **patrón arquitectónico [PATRÓN]**, no una obligación de desplegar seis servicios, seis repositorios o seis bases de datos.

## 5. Patrones reutilizables y sus límites

| Patrón | Clasificación | Naturaleza | Uso recomendado | No confundir con |
|---|---:|---|---|---|
| Bounded context con ownership explícito | **B** | [PATRÓN] | Mantener lenguaje, invariantes y autoridad dentro de cada dominio | Microservicio, base de datos o módulo de menú |
| Contrato de referencia + snapshot | **A/B** | [PATRÓN] | Compartir IDs estables, referencias externas y condiciones históricas pertinentes | Compartir un agregado mutable entre CRM, OMS y ERP |
| Lineage documental | **B** | [PATRÓN] | Enlazar solicitud → documento → hecho → corrección con lectura cruzada | Transferir automáticamente el efecto del documento al consumidor |
| Audit trail con evidencia tipada | **A/B** | [OFICIAL] orientativo + [PATRÓN] | Actor, instante, origen, acción, antes/después, motivo, correlación, resultado y evidencia | Un log técnico que pruebe por sí solo la validez de una operación |
| Corrección compensatoria | **B** | [PATRÓN] | Reversa, enmienda, ajuste o nueva versión según el contexto | Misma reversa para stock, factura, pago y oportunidad |
| Bandeja de excepciones | **B** | [PATRÓN] | Trabajo pendiente con dueño, SLA, aprobación y resolución | Política común que resuelva todas las excepciones |
| Gateway de integración | **A/B/E** | [PATRÓN] | Validar contrato, deduplicar, correlacionar, reintentar, poner en dead-letter y exponer estado | Sistema maestro de pedidos, stock o pagos |
| Read model / proyección | **B** | [PATRÓN] | Vista compuesta de pedido, preparación, entrega, factura y cobro | Escritura de vuelta en dominios fuente desde un tablero |
| Segregación de funciones | **B** | [OFICIAL] como control de riesgo; política local | Separar captura, aprobación, ejecución, revisión y auditoría según riesgo | Roles nominales de un proveedor o separación idéntica en todas las empresas |
| BPMN como contrato de conversación | **A/B** | [OFICIAL] + [PATRÓN] | Documentar pools, mensajes, eventos, excepciones y compensación antes de implementar | Modelo de tablas o garantía de transacción distribuida |

### Evidencia de proveedor reutilizada con precisión

La Fase 1 documentó ejemplos de ERPNext, Dynamics 365, Oracle Fusion y SAP: matching 2/3 vías, estados de pedido, holds, orquestación, POS, cycle counting, packing, oportunidades y actividades ([06-SOURCES.md](../research/06-SOURCES.md) §1–§4). Son **[PROVEEDOR]** y sirven para probar que un caso existe en un producto concreto; no prueban que:

- el nombre o estado deba existir en HOLAMIGO;
- la secuencia sea universal;
- la capacidad esté incluida en otra edición/licencia;
- el control sea exigido por ISO, GS1, APQC, IFRS o la ley colombiana;
- la configuración del proveedor sea una buena política para la empresa.

### Fichas de patrones reutilizables

Las siguientes fichas detallan los patrones de §5. Todos están marcados **[PATRÓN]**: son decisiones de modelado para HOLAMIGO, no estándares externos. Los estándares citados aportan vocabulario, controles o criterios; no convierten el patrón en obligatorio.

#### P01 — Bounded context con ownership explícito

- **Descripción:** cada contexto gobierna un lenguaje, hechos e invariantes propios y publica referencias o hechos confirmados.
- **Problema:** CRM, OMS, WMS y ERP usan palabras iguales con significados distintos; un modelo universal oculta la autoridad.
- **Sistemas:** los cuatro contextos; identidad, integración y auditoría como capacidades transversales.
- **Reglas:** el dueño del contexto valida cambios; los consumidores no escriben directamente en sus agregados; compartir ID no comparte invariantes.
- **Variantes:** monolito modular, módulos desplegables o servicios independientes; la frontera conceptual precede a la física.
- **Restricciones:** no decide el tamaño de base de datos, repositorio, equipo o servicio; la organización puede requerir límites distintos.
- **Ejemplo:** OMS publica `demanda-liberada`; WMS confirma `pick-confirmado`; ERP no inventa ninguno de los dos.
- **Reutilización:** mapa de §4 y bounded contexts de `05-COMPARATIVE-ANALYSIS.md`.
- **Riesgos:** microservicios por moda, duplicación de datos sin ownership, escrituras cruzadas y estados derivados por heurística.
- **Fuentes:** [Azure domain analysis](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/domain-analysis); [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §4.

#### P02 — Contrato de referencia + snapshot

- **Descripción:** un consumidor conserva un identificador estable y copia las condiciones necesarias para interpretar un hecho histórico.
- **Problema:** leer siempre el maestro mutable actual cambia retroactivamente el significado de un pedido, factura o actividad.
- **Sistemas:** CRM→OMS, OMS→WMS/ERP, WMS→ERP, DIAN y socios GS1.
- **Reglas:** registrar autoridad, versión, fecha efectiva, referencia externa y datos copiados; no convertir el snapshot en maestro.
- **Variantes:** referencia solamente, snapshot parcial, snapshot firmado o snapshot enriquecido por evento.
- **Restricciones:** duplicar datos crea reconciliación; un snapshot no reemplaza la fuente ni habilita edición en el origen.
- **Ejemplo:** OMS conserva precio, dirección y condiciones aceptadas al crear el pedido aunque CRM cambie después.
- **Reutilización:** identidad, producto/UOM, parte, ubicación y `DocumentRef` de Fase 1.
- **Riesgos:** snapshots sin versión, PII innecesaria, referencias rotas y diferencias no detectadas entre fuente y copia.
- **Fuentes:** [GS1 Standards Repository](https://ref.gs1.org/standards/); [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §2–§4.

#### P03 — Lineage documental

- **Descripción:** enlaza solicitud, documento, hecho confirmado, efecto y corrección sin atribuir automáticamente el efecto del uno al otro.
- **Problema:** una auditoría no puede explicar de dónde salió un saldo, una cantidad o una decisión.
- **Sistemas:** ERP, WMS, OMS, CRM, integración y auditoría.
- **Reglas:** cada enlace registra relación, dirección, actor, tiempo, versión y correlación; las relaciones parciales y muchas-a-muchas son explícitas.
- **Variantes:** lineage síncrono, eventual, de documento fiscal, de bulto GS1 o de corrección compensatoria.
- **Restricciones:** lineage no es workflow ni autoridad contable; una referencia válida no prueba que el hecho relacionado ocurrió.
- **Ejemplo:** orden de compra→recepción parcial→factura→hold→decisión de excepción→pago aplicado.
- **Reutilización:** compras, pedidos, devoluciones, integraciones y auditoría; conservar la semántica local de cada documento.
- **Riesgos:** enlaces circulares, datos sobrescritos, duplicados por reintento y dependencia de estados actuales para reconstruir historia.
- **Fuentes:** [OMG BPMN 2.0.2](https://www.omg.org/spec/BPMN/); [ISO 19011:2026](https://www.iso.org/standard/19011); [01-ERP.md](../research/01-ERP.md) §G–§N.

#### P04 — Audit trail con evidencia tipada

- **Descripción:** registra eventos de negocio, seguridad, integración y auditoría con tipos y campos suficientes para reconstruir decisiones.
- **Problema:** un `audit_log` genérico o una marca `updated_by` no explican qué se intentó, qué se confirmó ni con qué evidencia.
- **Sistemas:** los cuatro contextos y el gateway de integración.
- **Reglas:** actor, instante, acción, objeto/versiones, resultado, motivo, origen, correlación y evidencia; acceso restringido e integridad protegida.
- **Variantes:** log local, repositorio de lectura transversal, evidencia inline o referencia a objeto con hash/retención.
- **Restricciones:** no define valor probatorio, firma electrónica, custodia, retención legal ni inmutabilidad por sí solo.
- **Ejemplo:** una diferencia de caja relaciona declaración, esperado, actor, aprobación, soporte y efecto compensatorio.
- **Reutilización:** arqueo, recepción, conteo, hold, devolución, pago, consentimiento y cambios de oportunidad.
- **Riesgos:** registrar secretos/PII, permitir edición silenciosa, no sincronizar relojes, retener sin política o producir ruido sin evidencia útil.
- **Fuentes:** [ISO/IEC 27001:2022](https://www.iso.org/standard/27001); [ISO/IEC 27002:2022](https://www.iso.org/standard/75652.html); [NIST SP 800-53 5.2.0](https://csrc.nist.gov/News/2025/nist-releases-revision-to-sp-800-53-controls); [ISO 19011:2026](https://www.iso.org/standard/19011).

#### P05 — Corrección compensatoria

- **Descripción:** corrige un hecho confirmado mediante reversa, enmienda, ajuste, nueva versión o evento compensatorio, conservando el original.
- **Problema:** editar o borrar recepción, factura, pago, stock u oportunidad destruye trazabilidad y puede romper saldos.
- **Sistemas:** ERP/WMS/OMS/CRM; DIAN y bancos agregan reglas externas.
- **Reglas:** la corrección tiene motivo, actor, autorización, fecha, referencia al original y efecto calculable; cada contexto define qué puede revertirse.
- **Variantes:** reversa total, ajuste parcial, nota crédito/débito, cancelación, nueva versión o compensación operativa.
- **Restricciones:** no existe una reversa universal; una corrección fiscal/contable no se resuelve con una edición WMS.
- **Ejemplo:** una recepción dañada se mantiene; se registra rechazo/cuarentena y ajuste autorizado, sin cambiar la cantidad recibida para que coincida con la factura.
- **Reutilización:** todos los contextos, con una política local por documento y periodo.
- **Riesgos:** doble compensación, periodo cerrado, corrección sin evidencia, saldos negativos y divergencia entre fuente y read model.
- **Fuentes:** [IFRS Conceptual Framework](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/); [ISO 9001:2026](https://www.iso.org/standard/9001?browse=ics); [01-ERP.md](../research/01-ERP.md) §I–§K.

#### P06 — Bandeja de excepciones

- **Descripción:** convierte discrepancias y fallas en trabajo tipado con dueño, severidad, evidencia, decisión, vencimiento y resolución.
- **Problema:** una tolerancia o coincidencia numérica puede aprobar silenciosamente un faltante, daño, pago duplicado o contacto no consentido.
- **Sistemas:** ERP, WMS, OMS, CRM e integración.
- **Reglas:** la excepción no altera automáticamente el hecho fuente; exige política local, responsable, transición y trazabilidad.
- **Variantes:** cola por contexto, cola transversal, escalamiento por SLA, aprobación en dos niveles o cuarentena.
- **Restricciones:** la bandeja coordina trabajo; no reemplaza la invariante financiera, física, comercial o de consentimiento.
- **Ejemplo:** factura mayor a orden/recepción queda en hold; AP decide con evidencia, mientras WMS conserva cantidades.
- **Reutilización:** matching, short pick, daño, devolución, duplicado, conflicto de integración y consentimiento.
- **Riesgos:** cola sin dueño, SLA ficticio, aprobación automática, excepción permanente y falta de resolución verificable.
- **Fuentes:** [ISO 9001:2026](https://www.iso.org/standard/9001?browse=ics); [NIST SP 800-53 5.2.0](https://csrc.nist.gov/pubs/sp/800/53/r5/upd1/final); [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §5.

#### P07 — Gateway de integración idempotente

- **Descripción:** recibe, valida, correlaciona, deduplica, reintenta, rechaza y expone el estado de mensajes sin gobernar el dominio receptor.
- **Problema:** reintentos, duplicados, caídas y orden eventual producen doble pedido, doble pago o pérdida silenciosa.
- **Sistemas:** ERP/WMS/OMS/CRM, DIAN, bancos, GS1, transportistas y proveedores.
- **Reglas:** clave externa, correlación, versión de contrato, ventana de deduplicación, estado visible, retry policy y dead-letter; la confirmación la emite el dueño del hecho.
- **Variantes:** síncrono, outbox/inbox, webhook, batch EDI, offline eventual o broker con reordenamiento.
- **Restricciones:** idempotencia no resuelve conflicto semántico ni autorización; una respuesta HTTP exitosa no confirma el negocio.
- **Ejemplo:** DIAN rechaza una factura; el gateway conserva la respuesta, no duplica el envío y ERP decide corrección/reenvío.
- **Reutilización:** todos los contratos de hechos; seleccionar transporte después de conocer volumen y confiabilidad.
- **Riesgos:** claves inestables, reintento no seguro, payload sensible, dead-letter olvidado y aceptar mensajes fuera de secuencia.
- **Fuentes:** [GS1 Standards Repository](https://ref.gs1.org/standards/); [NIST SP 800-53 5.2.0](https://csrc.nist.gov/pubs/sp/800/53/r5/upd1/final); [DIAN SFE](https://micrositios.dian.gov.co/sistema-de-facturacion-electronica/normatividad/); [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §4.

#### P08 — Read model / proyección transversal

- **Descripción:** consolida hechos publicados para consulta, indicadores y operación, sin escribir de vuelta en los agregados fuente.
- **Problema:** usuarios necesitan una vista de pedido, preparación, entrega, factura y cobro, pero no existe un dueño único de todos esos hechos.
- **Sistemas:** BI, backoffice, CRM, OMS, WMS, ERP y observabilidad.
- **Reglas:** declarar fuentes, latencia, frescura, autoridad, conflictos y reconstrucción; distinguir dato confirmado de dato pendiente.
- **Variantes:** consulta en tiempo real, materialización eventual, analítica histórica, vista por sede o tablero ejecutivo.
- **Restricciones:** no reemplaza el sistema de registro, no corrige la fuente y puede estar temporalmente desactualizado.
- **Ejemplo:** la vista muestra `10/15 cumplidas`, `factura parcial`, `pago aplicado` y `devolución en inspección` sin inventar un único `completado`.
- **Reutilización:** dirección, servicio al cliente, operación y auditoría; separar consulta de comando.
- **Riesgos:** escribir desde el tablero, ocultar latencia, resolver conflictos por último escritor o mostrar inferencias como hechos.
- **Fuentes:** [APQC PCF 8.0](https://www.apqc.org/process-frameworks); [ISO 9001:2026](https://www.iso.org/standard/9001?browse=ics); [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §7–§8.

#### P09 — Segregación de funciones basada en riesgo

- **Descripción:** separa captura, aprobación, ejecución, revisión y auditoría cuando la combinación de capacidades crea riesgo material.
- **Problema:** el mismo usuario puede crear un egreso, aprobarlo y ocultar la diferencia; el control nominal no protege el proceso.
- **Sistemas:** ERP principalmente; WMS, OMS y CRM cuando hay ajustes, devoluciones, cambios de condiciones o acceso a PII.
- **Reglas:** definir conflictos, umbrales, sustituciones, emergencia, evidencia y revisión independiente; aplicar a la operación real, no solo al rol de pantalla.
- **Variantes:** dos personas, cuatro ojos, aprobación escalonada, control posterior o break-glass auditado.
- **Restricciones:** no existe una matriz universal de roles; tamaño de empresa, riesgo, ley y proceso cambian la separación necesaria.
- **Ejemplo:** cajero declara; supervisor aprueba diferencia; auditor revisa; el sistema conserva cada actor y no permite autoaprobación sensible.
- **Reutilización:** pagos, ajustes de stock, notas, devoluciones, cambios de precio, consentimientos y acceso a exportaciones.
- **Riesgos:** conflicto no modelado, usuario técnico con bypass, sustituto sin revisión, exceso de privilegio y falsa seguridad por nombres de rol.
- **Fuentes:** [ISO/IEC 27001:2022](https://www.iso.org/standard/27001); [ISO/IEC 27002:2022](https://www.iso.org/standard/75652.html); [NIST SP 800-53 5.2.0](https://csrc.nist.gov/pubs/sp/800/53/r5/upd1/final); [01-ERP.md](../research/01-ERP.md) §C/J.

#### P10 — BPMN como contrato de conversación

- **Descripción:** usa BPMN para acordar participantes, eventos, mensajes, excepciones y compensaciones antes de automatizar.
- **Problema:** un diagrama lineal hace parecer que cuatro sistemas confirmaron una transacción atómica cuando solo intercambiaron mensajes.
- **Sistemas:** CRM↔OMS↔WMS↔ERP y terceros.
- **Reglas:** distinguir sequence flow de message flow; asignar dueño del hecho; modelar rechazo, timeout, reintento, compensación y estado de integración.
- **Variantes:** colaboración entre pools, proceso interno, modelo ejecutable con motor o diagrama de excepción.
- **Restricciones:** BPMN 2.0.2 no define API, persistencia, ledger, seguridad ni consistencia distribuida; extensiones de proveedor deben etiquetarse.
- **Ejemplo:** CRM publica aceptación; OMS valida/retiene/libera; WMS confirma cantidades; ERP procesa factura según política; cada confirmación puede fallar separadamente.
- **Reutilización:** procure-to-pay, order-to-fulfillment, devoluciones, CRM y conciliaciones.
- **Riesgos:** diagramas sin versión, automatizar decisiones no aprobadas, eventos ambiguos y confundir mensaje enviado con hecho confirmado.
- **Fuentes:** [OMG BPMN 2.0.2](https://www.omg.org/spec/BPMN/); [OMG normative PDF](https://www.omg.org/spec/BPMN/2.0.2/PDF); [03-OMS.md](../research/03-OMS.md) §D/I; [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md) §4.

## 6. Contabilidad, inventario y facturación: frontera no negociable

### 6.1 Principios contables de referencia

- El **Conceptual Framework 2018** guía conceptos de entidad que informa, activos, pasivos, ingresos, gastos, reconocimiento, baja, medición, presentación y revelación. Es marco conceptual, no plan de cuentas ni algoritmo universal.
- **IFRS 15** ordena identificar contrato, obligaciones de desempeño, precio, asignación y reconocimiento cuando se satisface la obligación mediante transferencia de control. Por eso OMS puede aportar contrato, línea, entrega y evidencia, pero **no decide solo** el reconocimiento del ingreso.
- **IAS 2** exige tratar el costo de inventarios, su medición al menor entre costo y valor neto realizable y fórmulas aplicables. WMS debe conservar cantidades, lotes, ubicaciones y movimientos; la valoración y el costo contable pertenecen a la política/contabilidad de la entidad.
- **IAS 8** gobierna selección/cambio de políticas, cambios de estimación y correcciones de errores. Una modificación de software no reemplaza la decisión contable ni el tratamiento retrospectivo/prospectivo que corresponda.

### 6.2 Aplicación HOLAMIGO

| Hecho | Autoridad operativa | Efecto contable posible | Decisión D/C/P |
|---|---|---|---|
| Pedido aceptado | OMS | Compromiso comercial; no ingreso automático | **C**; política de reconocimiento [PENDIENTE] |
| Recepción física | WMS | Puede alimentar inventario/recepción no facturada según política | **C**; cuenta y momento [PENDIENTE] |
| Entrega/despacho | WMS/OMS/TMS según hecho | Puede ser evidencia para IFRS 15, pero depende de control/contrato | **C**; no heurística |
| Factura | ERP/facturación externa | Documento y obligación según marco y jurisdicción | **C/E**; DIAN y política contable [PENDIENTE] |
| Pago informado | ERP/banco/proveedor de pagos | Movimiento reportado; conciliación es otra operación | **C/E**; evidencia externa [PENDIENTE] |
| Ajuste de stock | WMS/ERP | Puede impactar costo/pérdida | **C**; autorización y cuenta [PENDIENTE] |

### 6.3 Colombia como dependencia externa

La DIAN mantiene una página oficial de normatividad del sistema de facturación electrónica y sus modificaciones. Esa página es un **punto de entrada oficial**, no una autorización para asumir la versión de anexo técnico aplicable a HOLAMIGO. Antes de implementar una integración se debe fijar: obligado, tipo de documento, proveedor tecnológico o servicio, versión del anexo técnico, validación previa, entrega, rechazo, notas, conservación y responsable legal.

## 7. Seguridad, auditoría y evidencia

### 7.1 Línea base de control

| Control | Base oficial | Requisito reusable | Configuración/pending |
|---|---|---|---|
| Identidad, autenticación y mínimo privilegio | ISO/IEC 27001/27002; NIST AC/IA | Toda operación sensible debe poder atribuirse a una identidad y una función | MFA, sesiones, dispositivos, break-glass y matriz de roles [PENDIENTE] |
| Segregación de funciones | ISO 9001/27001 como gestión de riesgos; NIST AC/CM | Separar captura, aprobación, ejecución y revisión donde el riesgo lo justifique | Roles, umbrales, sustituciones y conflictos [PENDIENTE] |
| Eventos auditables | NIST SP 800-53 5.2.0 AU-2/AU-3/AU-12 | Definir qué se registra y contener tipo de evento, actor, tiempo, origen, resultado, objeto y correlación | Eventos por contexto, PII mínima y retención [PENDIENTE] |
| Tiempo y correlación | NIST AU-8/AU-12 | Timestamps comparables y correlación entre sistemas | Fuente de tiempo, tolerancia, zona horaria y desfase offline [PENDIENTE] |
| Protección y capacidad del log | NIST AU-4/AU-5/AU-9/AU-11 | Proteger integridad/confidencialidad, detectar fallas, conservar y exportar según riesgo | Retención legal, almacenamiento, acceso auditor y borrado seguro [PENDIENTE] |
| Revisión y respuesta | ISO 19011; NIST AU-6 | Revisar evidencia, investigar anomalías y documentar conclusiones | Frecuencia, alertas, responsables y escalamiento [PENDIENTE] |
| Seguridad de aplicación | OWASP ASVS 5.0.0 | Convertir requisitos web/API en verificaciones versionadas, por ejemplo `v5.0.0-...` | Nivel ASVS objetivo, excepciones y pruebas [PENDIENTE] |
| Riesgo empresarial y proveedores | NIST CSF 2.0; ISO/IEC 27001 | Definir perfil actual/objetivo, riesgo, tratamiento y evidencia del tercero | Alcance del ISMS, proveedores críticos, continuidad y privacidad [PENDIENTE] |

### 7.2 Qué debe poder auditarse en los cuatro contextos

Como capacidad **B**, el audit trail debe permitir reconstruir: quién actuó, qué objeto/versiones tocó, qué se intentó, qué se confirmó, cuándo y desde dónde, qué evidencia se adjuntó, qué política se evaluó, qué aprobación ocurrió, qué mensaje externo correlacionó y cómo se corrigió. El contenido exacto es local: un conteo WMS necesita ubicación/cantidad; una factura ERP necesita documento/periodo; una oportunidad CRM necesita autoría y consentimiento; un cambio OMS necesita línea, etapa y compensación.

Un log de auditoría no es automáticamente inmutable, evidencia legal, firma electrónica, no repudio ni cumplimiento fiscal. Esas propiedades requieren diseño criptográfico/operativo, política, proveedor y jurisdicción específicos **[PENDIENTE]**.

## 8. Tabla de evidencia y pendientes

### 8.1 Evidencia verificada

| Evidencia | Estado al 2026-11-03 | Qué prueba | Límite | Acción HOLAMIGO |
|---|---|---|---|---|
| APQC PCF 8.0 | Verificada en APQC | Taxonomía vigente, diferencia proceso/capacidad y adaptación | No es modelo ni control | Mapear procesos actuales y conservar IDs/versión del mapa |
| GS1 26.0 / GLN 3.0.2 / EPCIS 2.0.1 / CBV 2.0.0 | Verificada en repositorio GS1 y archivo de versiones | Identificación, ubicaciones y visibilidad interoperable | Adopción depende de ecosistema; no define negocio completo | Decidir socios, claves, master data y eventos requeridos |
| BPMN 2.0.2 | Verificada en catálogo OMG | Especificación formal de notación/semántica/intercambio | No define reglas HOLAMIGO | Crear convención local de pools, mensajes, eventos y compensación |
| ISO 9001:2026 | Verificada en ISO | Edición actual del QMS y reemplazo de 2015 | Certificación voluntaria; alcance organizacional | Definir si el QMS forma parte del alcance y qué evidencia se conserva |
| ISO 19011:2026 | Verificada en ISO | Guía vigente de auditoría de sistemas de gestión | No certificable por sí sola | Diseñar programa, criterios, competencia y trazabilidad de auditorías |
| IFRS/IASB | Verificada en IFRS Foundation | Principios contables de referencia | Adopción local y hechos concretos requieren contador | Fijar política contable, autoridad ERP y reconciliación con hechos |
| ISO/IEC 27001/27002 | Verificada en ISO | ISMS y guía de controles vigentes | Implementar no equivale a certificar | Definir alcance, riesgo y Statement of Applicability |
| NIST CSF 2.0 / SP 800-53 5.2.0 | Verificada en NIST | Resultados de riesgo y catálogo de controles actualizado | Guía; no ley colombiana ni equivalencia ISO | Construir perfil y matriz de controles/evidencia |
| OWASP ASVS 5.0.0 | Verificada en OWASP | Requisitos versionados para verificación de aplicaciones | Estándar comunitario, no certificación legal | Seleccionar nivel y versionar referencias en pruebas/contratos |
| DIAN SFE | Portal oficial verificado; aplicabilidad no cerrada | Existencia de normativa y cambios oficiales | No prueba obligación, anexo aplicable ni diseño de integración | Revisión legal/contable y matriz de documentos/estados |
| Fase 1 | Seis documentos leídos y reutilizados | Lenguaje, escenarios, límites y fuentes de proveedor ya investigados | No sustituye entrevistas, pruebas ni asesoría | Mantener referencias locales y no reabrir Fase 1 sin nueva evidencia |

### 8.2 Pendientes antes de convertir esto en diseño

| Pendiente | Clasificación | Por qué bloquea una decisión | Responsable sugerido |
|---|---:|---|---|
| Alcance jurídico/contable colombiano: NIIF adoptadas, DIAN, documentos, notas, retenciones, firma y conservación | **C/E** | La misma operación puede tener tratamiento distinto por entidad, régimen y documento | Contador + asesor tributario + responsable de producto |
| Empresa, sede, parte, cliente/proveedor y propietario de stock | **D/C** | Sin ownership no hay autoridad ni permisos coherentes | Negocio + arquitectura |
| Política de ingreso, inventario, devoluciones, anticipos, pagos reportados/verificados/conciliados | **C/D** | Impide derivar efectos ERP desde hechos OMS/WMS | Finanzas + operaciones |
| Adopción GS1: claves, socios, licencias, campos, eventos y GDSN/EPCIS | **A/E/D** | No toda empresa o socio requiere el mismo intercambio | Operaciones + integración + socios |
| PCF 8.0 adaptado: procesos, owners, métricas e IDs | **B/D** | Un mapa genérico no describe la operación real | Process owner + negocio |
| Convención BPMN: pools, eventos, mensajes, errores, compensación y versionado | **A/B/D** | Sin convención los diagramas se vuelven ilustraciones ambiguas | Arquitectura + process owners |
| Modelo de seguridad y privacidad: amenazas, PII, acceso, MFA, dispositivos, offline, terceros y retención | **A/B/D/E** | La lista de controles no define el riesgo ni el alcance | Seguridad + legal + operaciones |
| Auditoría: eventos, correlación, reloj, acceso, exportación, retención y respuesta | **A/B/D** | Un `audit_log` genérico no garantiza evidencia útil | Seguridad + auditoría + dueños de contexto |
| Edición/licencia/versiones objetivo de proveedores de Fase 1 | **D/E** | Sus estados y funciones pueden cambiar o no estar contratados | Compras + arquitectura |
| Pruebas de escenarios transversales: parcialidad, daño, devolución, duplicado, reintento, offline y corrección | **B/C/E** | Permiten verificar límites, no solo leer documentación | QA conceptual + dueños de contexto |

## 9. Referencias oficiales directas

### Estándares y marcos

- [APQC PCF FAQ](https://www.apqc.org/process-frameworks/pcf-faqs) · [Process Frameworks / PCF 8.0](https://www.apqc.org/process-frameworks) · [PCF Business Rules](https://www.apqc.org/sites/default/files/files/PCF%20Collateral/PCF%20Business%20Rules.pdf)
- [GS1 Standards Repository](https://ref.gs1.org/standards/) · [General Specifications 26.0.0](https://ref.gs1.org/standards/genspecs/26.0.0/) · [GLN Allocation Rules 3.0.2](https://ref.gs1.org/standards/gln-allocation/3.0.2/) · [EPCIS 2.0.1](https://ref.gs1.org/standards/epcis/2.0.1/) · [CBV 2.0.0](https://ref.gs1.org/standards/cbv/2.0.0/) · [EPCIS archive](https://ref.gs1.org/standards/epcis/archive)
- [OMG BPMN 2.0.2](https://www.omg.org/spec/BPMN/2.0.2/PDF) · [OMG specifications catalog](https://www.omg.org/specifications/)
- [ISO 9001:2026](https://www.iso.org/standard/9001?browse=ics) · [ISO 9001 transition](https://www.iso.org/quality-management/iso-9001-2026) · [ISO 19011:2026](https://www.iso.org/standard/19011)
- [IFRS Conceptual Framework](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/) · [IFRS 15](https://www.ifrs.org/issued-standards/list-of-standards/ifrs-15-revenue-from-contracts-with-customers/) · [IAS 2](https://www.ifrs.org/issued-standards/list-of-standards/ias-2-inventories/) · [IAS 8](https://www.ifrs.org/issued-standards/list-of-standards/ias-8-basis-of-preparation-of-financial-statements/)
- [ISO/IEC 27001:2022](https://www.iso.org/standard/27001) · [ISO/IEC 27001 Amd 1:2024](https://www.iso.org/standard/88435.html) · [ISO/IEC 27002:2022](https://www.iso.org/standard/75652.html)
- [NIST CSF 2.0](https://www.nist.gov/publications/nist-cybersecurity-framework-csf-20) · [NIST SP 800-53 Release 5.2.0](https://csrc.nist.gov/News/2025/nist-releases-revision-to-sp-800-53-controls)
- [OWASP ASVS 5.0.0](https://asvs.owasp.org/)
- [DIAN — normatividad del sistema de facturación electrónica](https://micrositios.dian.gov.co/sistema-de-facturacion-electronica/normatividad/) · [DIAN — sistema de factura electrónica](https://www.dian.gov.co/impuestos/Paginas/Sistema-de-Factura-Electronica/Sistema-de-Factura-Electronica.aspx)

### Evidencia de proveedor ya citada en Fase 1

Usar [06-SOURCES.md](../research/06-SOURCES.md) como índice exacto de ERPNext/Frappe, Microsoft Dynamics 365, Oracle Fusion y SAP. Esas fuentes se conservan para comparar capacidades, excepciones y vocabulario observado; se etiquetan **[PROVEEDOR]** y no se presentan como estándares oficiales.

