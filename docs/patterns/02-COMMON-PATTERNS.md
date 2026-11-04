# HOLAMIGO CORE · Fase 2 · 02 — Patrones comunes

**Corte de investigación:** 2026-11-03.  
**Alcance:** patrones transversales para CRM, OMS, WMS y ERP; no es una especificación de Laravel, tablas, endpoints, UI ni despliegue.  
**Base obligatoria:** esta fase reutiliza los seis documentos de `docs/research/` y no repite su investigación de ERP/WMS/OMS/CRM.  
**Aplicabilidad:** un patrón común puede ser un contrato, una capacidad reutilizable o una regla de infraestructura; no convierte los cuatro contextos en un único dominio.

> **Regla de lectura:** que una práctica aparezca en ERPNext, Dynamics 365, Oracle o SAP no la convierte en estándar oficial. Las capacidades comerciales de proveedor se citan como evidencia de producto (`[PV]`), nunca como norma universal.

## 0. Base documental y convención de evidencia

### 0.1 Documentos de Fase 1 reutilizados

| Referencia | Uso en este documento |
|---|---|
| [F1-ERP](../research/01-ERP.md) | Separación entre orden, recepción, factura, pago, sesión de caja, aplicación y conciliación; corrección controlada y límites financieros. |
| [F1-WMS](../research/02-WMS.md) | Intención frente a hecho físico; saldos por estado; tareas; recepción, picking, packing, conteos, idempotencia y reversas. |
| [F1-OMS](../research/03-OMS.md) | Estados independientes por pedido/línea/cumplimiento; holds, cambios, parcialidades, devoluciones y prueba de entrega. |
| [F1-CRM](../research/04-CRM.md) | Separación entre persona, organización, relación, lead, oportunidad, actividad e historial; identidad y consentimiento pendientes. |
| [F1-COMP](../research/05-COMPARATIVE-ANALYSIS.md) | Matriz transversal de autoridad, invariantes, estados, excepciones, contratos y trade-off entre límites lógicos y servicios físicos. |
| [F1-SOURCES](../research/06-SOURCES.md) | Índice de fuentes de proveedores ya consultadas; se citan por el contexto preciso, sin duplicar sus afirmaciones. |

### 0.2 Clasificación solicitada

| Marca | Significado | Pregunta de control |
|---|---|---|
| **A — infraestructura universal** | Capacidad técnica o de control que puede servir a varios contextos sin decidir su semántica de negocio. | ¿Puede proveerse sin apropiarse de la autoridad de CRM, OMS, WMS o ERP? |
| **B — capacidad empresarial reutilizable** | Capacidad de negocio que puede repetirse en varios contextos, con políticas locales. | ¿Qué contrato es común y qué regla debe aportar cada contexto? |
| **C — regla específica de dominio** | Invariante cuyo significado depende de una frontera: stock, pago, factura, pedido, relación o actividad. | ¿Qué contexto es autoridad y qué hecho lo prueba? |
| **D — configuración de empresa** | Parámetro elegido por empresa, sede, almacén, canal, producto, rol o jurisdicción. | ¿Qué versión y vigencia tiene el parámetro? |
| **E — integración externa** | Identidad, mensaje o hecho que depende de un sistema o actor externo. | ¿Quién es el sistema de registro, cómo se confirma y cómo se reintenta? |

### 0.3 Estado de la afirmación

Cada patrón combina una clasificación `A–E` con uno o más estados:

- **[EO] Estándar oficial:** publicado por un organismo de normalización o entidad propietaria del estándar. Su existencia no prueba cumplimiento de HOLAMIGO.
- **[PV] Práctica de proveedor:** capacidad, nombre, estado o flujo documentado por ERPNext, Microsoft, Oracle o SAP. No se exporta automáticamente al modelo.
- **[PA] Patrón arquitectónico:** recomendación de diseño o síntesis de ingeniería; debe validarse contra escenarios y operación.
- **[P] Pendiente:** requiere entrevista, decisión de negocio, revisión legal/contable, versión contractual o prueba de integración.

## 1. Estándares y marcos aplicables — versión verificada

La siguiente tabla evita dos errores: presentar una guía como requisito de producto y presentar una capacidad comercial como norma. Los estándares sirven para orientar contratos, evidencia y controles; no sustituyen la definición de autoridad de cada contexto.

| Fuente y versión verificada | Qué es | Aplicación razonable en HOLAMIGO | Qué **no** prescribe |
|---|---|---|---|
| **APQC PCF Cross-Industry 8.0** [EO][T] | Taxonomía de procesos. APQC diferencia proceso de capacidad y describe el PCF como índice para inventariar, clasificar, comparar y mejorar procesos; la versión 8.0 es la última publicada al corte ([APQC PCF](https://www.apqc.org/process-frameworks), [FAQ](https://www.apqc.org/process-frameworks/pcf-faqs)). | Nombrar procesos, mapear dueño, entradas/salidas, indicadores y relaciones entre procure-to-pay, order-to-cash, warehouse, customer management y control. | Entidades, tablas, agregados, estados, APIs, permisos o arquitectura de microservicios. APQC dice expresamente que el PCF es un catálogo de actividades, no cómo se ejecutan. |
| **GS1 General Specifications 26.0.0** [EO][E] | Especificación GS1 para claves de identificación, atributos y portadores de datos; el repositorio oficial indica 26.0.0 como versión actual al corte ([repositorio GS1](https://ref.gs1.org/standards/), [General Specifications 26.0.0](https://ref.gs1.org/standards/genspecs/26.0.0/)). | Usar GTIN/GLN y atributos GS1 sólo cuando exista una relación comercial o integración que los requiera; conservar la clave externa, su autoridad y su fuente. | Que todo SKU, empresa, sucursal o ubicación de HOLAMIGO deba tener GTIN o GLN; que una clave GS1 sea el ID interno; que el estándar resuelva precios, stock, impuestos o catálogo local. |
| **GS1 EPCIS 2.0.1 + CBV 2.0.0** [EO][E] | Modelo para compartir visibilidad de eventos sobre objetos o documentos; EPCIS estructura el hecho alrededor de qué, cuándo, dónde y por qué. La corrección 2.0.1 de EPCIS fue publicada en 2025; CBV permanece 2.0.0 ([EPCIS/CBV artefacts](https://ref.gs1.org/standards/epcis/artefacts), [EPCIS 2.0](https://ref.gs1.org/standards/epcis/2.0.0/)). | Integrar trazabilidad física cuando un socio lo solicite: recepción, transformación, agregación, despacho, ubicación y estado; mapear eventos internos confirmados hacia EPCIS sin inventar eventos. | Que EPCIS sea el event bus interno, el libro de stock, el workflow de aprobación o el modelo de todos los eventos CRM/ERP. Su vocabulario y conformidad deben revisarse para el intercambio concreto. |
| **GS1 Global Traceability Standard 2.0.0** [EO][E] | Marco GS1 para diseñar trazabilidad interoperable de cadena de suministro; el repositorio oficial conserva 2.0.0 como versión actual ([GS1 Traceability](https://ref.gs1.org/standards/global-traceability/)). | Definir qué identificadores, datos maestros, datos transaccionales y eventos se deben conservar para seguir un objeto entre organizaciones. | Que la trazabilidad GS1 satisfaga por sí sola requisitos regulatorios, calidad, seguridad alimentaria, retención o evidencia legal del negocio. |
| **BPMN 2.0.2 (OMG) y ISO 19510:2013** [EO][T] | Notación formal para comunicar procesos. OMG publica BPMN 2.0.2 como especificación formal; el catálogo de especificaciones adoptadas identifica ISO 19510:2013 como la adopción ISO de la versión 2.0.1 ([BPMN 2.0.2](https://www.omg.org/spec/BPMN/2.0.2/), [OMG Specifications Catalog](https://www.omg.org/spec)). | Dibujar procesos, roles, eventos, compuertas, mensajes, excepciones y límites de responsabilidad de manera entendible para negocio y tecnología. | Que BPMN 2.0.2 y ISO 19510:2013 sean el mismo artefacto versionado, que un diagrama sea automáticamente ejecutable, que una compuerta defina autorización o que la notación reemplace invariantes de dominio y pruebas. |
| **ISO 9001:2026** [EO] | Requisitos para un sistema de gestión de la calidad; ISO identifica la edición 2026 como reemplazo de 2015 y permite su uso en organizaciones de cualquier sector ([ISO 9001](https://www.iso.org/standard/9001)). | Diseñar control de procesos, información documentada, medición, tratamiento de no conformidades, acciones correctivas y mejora. | Que una pantalla de aprobación, un audit log o un workflow “ISO” otorgue certificación. La certificación es voluntaria y requiere un sistema de gestión y auditoría, no sólo software. |
| **IFRS Conceptual Framework 2018; IFRS 18 desde 2027** [EO] | Marco conceptual para información financiera; IFRS 18 reemplaza IAS 1 y es aplicable a periodos desde 2027, con aplicación anticipada permitida ([Conceptual Framework](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/), [IFRS 18](https://www.ifrs.org/projects/completed-projects/2024/primary-financial-statements/)). | Mantener separados hechos operativos, reconocimiento contable, presentación y revelación; preservar base de acumulación, saldos, ajustes y periodos según política contable aplicable. | Que IFRS determine el flujo operativo de HOLAMIGO o sustituya la normativa colombiana. La elección entre IFRS completas, IFRS para PYMES y normas locales es [P]. |
| **IFRS for SMEs, tercera edición 2025** [EO][P] | Norma contable para entidades sin responsabilidad pública; efectiva para periodos desde 2027, con aplicación anticipada ([IFRS for SMEs](https://www.ifrs.org/issued-standards/ifrs-for-smes/)). | Considerarla al definir el perímetro del ledger, políticas de inventario, ingresos, instrumentos financieros y revelaciones si la entidad califica y la jurisdicción lo permite. | Que toda empresa pequeña pueda aplicarla automáticamente o que el software pueda decidir su elegibilidad. Requiere validación contable y normativa local. |
| **ISO/IEC 27001:2022** [EO] | Requisitos de un sistema de gestión de seguridad de la información; ISO la mantiene como edición publicada 2022 ([ISO/IEC 27001](https://www.iso.org/standard/27001)). | Gobierno de riesgos, alcance, activos, accesos, incidentes, proveedores, continuidad, revisión y mejora; traducir objetivos a controles verificables. | Que implementar controles de aplicación equivalga a certificación o que el estándar dicte Laravel, cifrado concreto o un esquema de permisos único. |
| **ISO/IEC 27002:2022** [EO][T] | Guía de controles y objetivos de seguridad; ISO aclara que no es certificable por sí sola ([ISO/IEC 27002](https://www.iso.org/standard/75652.html)). | Catálogo para seleccionar controles de acceso, criptografía, registro, monitoreo, seguridad de proveedores, respuesta y continuidad. | Que todos los 93 controles apliquen igual o que la guía sea una obligación legal universal. La selección debe surgir de riesgo y alcance. |
| **NIST CSF 2.0** [EO][T] | Marco de resultados de ciberseguridad aplicable a organizaciones de cualquier tamaño; NIST dice que no prescribe cómo alcanzar los resultados ([NIST CSF 2.0](https://www.nist.gov/publications/nist-cybersecurity-framework-csf-20)). | Organizar perfiles y resultados de gobernar, identificar, proteger, detectar, responder y recuperar; conectar riesgos con activos, integraciones y proveedores. | Certificación, una matriz de permisos concreta, controles fiscales o un diseño técnico obligatorio. |
| **ISO 19011:2026** [EO][T] | Guía vigente para principios de auditoría, programas de auditoría, realización y competencia; reemplaza ISO 19011:2018 ([ISO 19011](https://www.iso.org/standard/19011)). | Diseñar evidencia consultable, independencia, criterios, alcance, hallazgos, acciones y seguimiento de auditorías internas o de proveedores. | Certificación de un sistema, auditoría financiera completa o garantía de que un registro es íntegro sin controles de acceso, retención y custodia. |

**Aplicabilidad local pendiente:** Colombia, DIAN, contabilidad estatutaria, factura electrónica, retenciones, firma, protección de datos, conservación y requisitos sectoriales no se resuelven con las fuentes anteriores. Deben validarse con la normativa colombiana vigente, asesoría profesional y el caso concreto de cada empresa.

### 1.1 Principios contables que sí afectan los patrones

Estos principios orientan la frontera entre operación y finanzas; no autorizan al sistema a decidir por sí solo la política contable de una empresa.

| Principio | Consecuencia para el modelo | Límite |
|---|---|---|
| **Base de acumulación/devengo** | El reconocimiento financiero no debe depender únicamente de que haya entrado o salido efectivo; el hecho, el documento, la obligación y el pago se conservan separados. IAS 1 exige base de acumulación salvo información de flujos de efectivo ([IFRS IAS 1](https://www.ifrs.org/content/dam/ifrs/publications/pdf-standards/english/2022/issued/part-a/ias-1-presentation-of-financial-statements.pdf)). | El momento de reconocimiento, impuestos, inventario, ingresos y costos depende de la norma y política aplicable. |
| **Representación fiel y utilidad de la información** | El ledger debe conservar origen, soporte, periodo, moneda, cuenta, tercero, ajustes y relaciones; una cifra sin procedencia no es una explicación financiera suficiente. El Conceptual Framework incluye características cualitativas, reconocimiento, medición y baja ([IFRS Conceptual Framework](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/)). | Un audit trail técnico no convierte un hecho mal clasificado en información fiel. |
| **Partida doble** | Cuando un hecho se reconoce como asiento, débitos y créditos deben equilibrarse dentro del ledger y periodo correspondiente; el movimiento operativo anterior no debe mutarse para forzar el equilibrio. | No toda operación CRM, OMS, WMS o caja es un asiento contable; la frontera la define ERP y la política contable. |
| **Corte y periodos** | El periodo de contabilización, fecha del hecho, fecha de registro y fecha de compensación deben poder distinguirse; un periodo cerrado requiere ajuste o reversa según política. | La fecha de negocio no se puede reescribir para evitar una diferencia de corte. |
| **Presentación y revelación** | IFRS 18 cambia la presentación y revelación del rendimiento desde 2027; conviene no acoplar el modelo operativo a un reporte fijo ni llamar “cumplimiento IFRS” a un dashboard ([IFRS 18](https://www.ifrs.org/projects/completed-projects/2024/primary-financial-statements/)). | Aplicabilidad, transición y mapeo de cuentas requieren contador y jurisdicción. |

### 1.2 Seguridad y auditoría como controles, no como etiquetas

Los estándares de seguridad y auditoría orientan el sistema de gestión y los controles; no existe un “flujo ISO” universal. Para cada patrón se debe poder responder:

1. **Gobierno:** quién es dueño del riesgo, del dato y de la excepción.
2. **Acceso:** qué actor puede leer, crear, aprobar, ejecutar, exportar o revertir, y en qué contexto.
3. **Integridad:** cómo se evita la modificación silenciosa de hechos, configuraciones, mensajes y registros de auditoría.
4. **Detección:** qué señales muestran abuso, repetición, acceso anómalo, fallos de integración o cambios de configuración.
5. **Respuesta:** cómo se congela, revierte, investiga y comunica un incidente sin destruir la evidencia.
6. **Recuperación:** cómo se reconstruye el estado desde hechos confirmados, reintentos y respaldos probados.

ISO/IEC 27001 aporta requisitos del sistema de gestión; ISO/IEC 27002 aporta orientación de controles y no es certificable por sí sola; NIST CSF 2.0 organiza resultados de riesgo y no prescribe una implementación. ISO 19011 orienta la auditoría de sistemas de gestión. En HOLAMIGO, estas fuentes se usan como **[EO] de referencia**, mientras la selección, evidencia, retención y prueba concreta permanecen **[D/P]**.

## 2. Principios transversales

1. **Un hecho, una autoridad:** cada contexto es autoridad de sus hechos; los demás consumen referencias o snapshots.
2. **Intención no es hecho:** pedido, reserva, tarea, autorización y promesa no prueban recepción, picking, entrega, factura ni pago.
3. **Ciclos independientes:** una vista compuesta puede ser útil, pero no reemplaza los estados de pedido, línea, tarea, factura, pago, devolución, integración y auditoría.
4. **Confirmar antes de publicar:** un evento de negocio se publica después de que la transacción local confirmó el hecho; un mensaje fallido queda visible y reintentable.
5. **Corrección sin borrar evidencia:** cancelar, revertir, ajustar o enmendar son operaciones distintas; ninguna justifica borrar silenciosamente un hecho confirmado.
6. **Política explícita:** tolerancias, umbrales, vigencias, retención, numeración, aprobadores, expiración y rutas de excepción son configuración versionada, no verdades universales.
7. **Seguridad en el comando:** la autorización se valida en el caso de uso y en el contexto de datos, no sólo ocultando botones o rutas.
8. **Lecturas no escriben autoridad:** dashboards y read models proyectan hechos; no deben corregir CRM, OMS, WMS o ERP por inferencia.

## 3. Catálogo de patrones comunes

### P-01 — Frontera de autoridad y referencias

**Clasificación:** **A + B** · **[PA]** · aplica a los cuatro contextos.

**Problema.** `Cliente`, `Producto`, `Movimiento`, `Entrega` y `Cierre` aparecen en varios dominios, pero cada uno tiene invariantes distintas. Fase 1 ya estableció que CRM conserva la relación, OMS el compromiso, WMS el hecho físico y ERP el efecto financiero ([F1-COMP], secciones 1 y 4).

**Patrón.** Compartir un contrato de referencia mínimo —empresa, sede, persona/organización, producto/UOM, usuario, documento externo, correlación— y mantener el detalle en el contexto dueño. Una referencia debe declarar:

- `owner_context` y tipo semántico;
- ID estable y, cuando corresponda, snapshot de nombre, dirección, precio o condición acordada;
- vigencia y versión del dato observado;
- fuente externa y fecha de sincronización;
- política de qué ocurre si la fuente cambia o queda inactiva.

**Invariantes.** Un consumidor no puede convertir una referencia recibida en autoridad local. Un cambio de teléfono en CRM no reescribe una factura; una recepción WMS no crea por sí sola un pago; una factura ERP no prueba entrega.

**No generalizar.** No crear un mega-agregado `Customer` que posea identidad comercial, crédito, dirección de entrega, saldo, historial y consentimiento. La relación entre `Persona`, `Organización`, `Cuenta`, `Cliente transaccional` y `Tercero financiero` requiere decisión de negocio.

### P-02 — Ciclo de vida por dimensión

**Clasificación:** **B** · **[PA]**, con estados de proveedores **[PV]**.

**Problema.** Un único `completado` oculta parcialidades y hechos en paralelo. Fase 1 documentó que una orden puede estar entregada y no facturada, o facturada y no entregada ([F1-ERP], [F1-OMS]).

**Patrón.** Modelar ciclos separados y exponer una vista compuesta sólo como proyección:

| Dimensión | Ejemplos de estados analíticos | Autoridad |
|---|---|---|
| Pedido comercial | capturado, validado, bloqueado, aceptado, en cumplimiento, cumplido, remanente cerrado, cancelado | OMS |
| Línea | pendiente, asignada, parcial, completa, sustituida autorizada, cerrada | OMS + hechos WMS referenciados |
| Tarea física | creada, liberada, asignada, en ejecución, confirmada, excepción, revertida | WMS |
| Factura/obligación | borrador, registrada, en hold, parcial, saldada, anulada según regla contable | ERP |
| Pago | registrado, pendiente de confirmación, aplicado, no asignado, rechazado, reversado | ERP/banco según hecho |
| Devolución | solicitada, autorizada, recibida, inspeccionada, dispuesta, acreditada/reemplazada | OMS/WMS/ERP por dimensión |
| Integración | recibido, aceptado, rechazado, reintentando, en dead-letter, conciliado | Gateway/contexto receptor |

Los nombres son candidatos, no un enum universal. `Closed`, `Paid`, `Cancelled` y etapas de proveedor permanecen como evidencia [PV], no como estándar HOLAMIGO.

```mermaid
stateDiagram-v2
    state "Pedido OMS" as OMS {
        [*] --> Capturado
        Capturado --> Validado
        Validado --> Bloqueado: regla/hold
        Bloqueado --> Validado: liberación autorizada
        Validado --> EnCumplimiento
        EnCumplimiento --> EnCumplimiento: parcialidad
        EnCumplimiento --> Cumplido
        EnCumplimiento --> RemanenteCerrado
    }
    state "Pago ERP" as PAY {
        [*] --> Registrado
        Registrado --> ConfirmacionPendiente
        ConfirmacionPendiente --> Aplicado
        ConfirmacionPendiente --> Rechazado
        Aplicado --> Reversado
    }
    OMS -.-> PAY: referencia; no transición compartida
```

**Riesgo de generalización.** Un estado cabecera calculado por heurística no puede autorizar despacho, pago ni cierre contable. Debe declararse qué ejes componen la vista y qué hecho la actualiza.

### P-03 — Máquina de estados explícita y transición guardada

**Clasificación:** **A + B** · **[PA]**; las transiciones concretas son **C/D**.

**Patrón.** Cada ciclo define estados, eventos/comandos permitidos, guardas, actor autorizado, evidencia requerida, efecto, fecha efectiva y ruta de compensación. Una transición inválida debe producir una excepción explicable, no un cambio silencioso.

| Elemento | Debe quedar explícito |
|---|---|
| Estado | significado positivo y qué no significa |
| Comando | intención del actor, no hecho inventado |
| Guarda | condición que debe cumplirse antes de avanzar |
| Transición | estado anterior, nuevo estado, actor, timestamp y razón |
| Efecto | cambio local, tarea derivada o evento publicado |
| Reversa | si es posible, quién la autoriza y qué documento compensa |
| Vigencia | versión de política y fecha efectiva |

**BPMN.** BPMN 2.0.2 puede comunicar el flujo de tareas y mensajes; no reemplaza las guardas del dominio ni prueba que una tarea se ejecutó. Un diagrama que muestra `Enviar` no demuestra `EntregaConfirmada`.

**Riesgo de generalización.** Reutilizar una máquina `Draft → Approved → Closed` para oportunidad, conteo, pago y periodo contable crea transiciones semánticamente falsas.

### P-04 — Autorización contextual y segregación de funciones

**Clasificación:** **A + B** · **[PA]**, alineable con **[EO]** ISO/IEC 27001/27002 e ISO 9001; matriz concreta **D/P**.

**Patrón.** Autorizar el comando con mínimo privilegio y contexto, evaluando:

- identidad del actor y rol vigente;
- empresa, sede, almacén, canal o territorio;
- relación del actor con el documento;
- operación y transición solicitada;
- sensibilidad, importe, cantidad, estado y riesgo;
- conflicto de funciones (capturar ≠ aprobar ≠ ejecutar ≠ revisar);
- propósito y alcance de lectura de datos personales;
- evidencia adicional y escalamiento.

```mermaid
flowchart TD
    A[Actor solicita comando] --> B{Identidad y sesión válidas}
    B -->|No| X[Rechazar y auditar]
    B -->|Sí| C{Alcance contextual permitido}
    C -->|No| X
    C -->|Sí| D{Transición y política vigentes}
    D -->|No| Y[Excepción / hold]
    D -->|Sí| E{Segregación satisfecha}
    E -->|No| Y
    E -->|Sí| F[Ejecutar transacción local]
    F --> G[Registrar evidencia y publicar hecho]
```

**No confundir.** RBAC, ABAC, workflow de aprobación y segregación de funciones son mecanismos relacionados pero no equivalentes. Una autorización de lectura no permite modificar; una aprobación no ejecuta el pago; un rol de proveedor no es automáticamente el rol organizacional de HOLAMIGO.

**Riesgo.** Resolver permisos sólo en UI permite invocar el comando por otra ruta. Resolverlos sólo por rol global ignora empresa, monto, propiedad y estado.

### P-05 — Aprobación como decisión trazable

**Clasificación:** **B** · **[PA]**; umbrales y aprobadores **D**.

**Patrón.** Una aprobación es un acto con objeto, versión, decisión, actor, fecha, motivo, evidencia y política aplicada. Puede liberar una excepción, no transformar por sí sola la operación en pago, recepción, ajuste o devolución.

**Modelo común mínimo:** `Solicitud → Pendiente → Aprobada/Rechazada/Devuelta/Expirada → Ejecución o cierre`.

**Aplicaciones.** Diferencia de caja, discrepancia de matching, ajuste WMS, hold OMS, fusión CRM, compra urgente, devolución y cambio sensible.

**Reglas.** El aprobador no debe ser la misma persona que ejecuta una excepción sensible; una decisión debe apuntar a la versión que evaluó; cambiar la solicitud después de aprobarla crea una nueva versión o reinicia la decisión.

**Riesgo de generalización.** Un motor de aprobación transversal no sabe si una cantidad es elegible para stock, si un débito/crédito está equilibrado o si un crédito fiscal es procedente. El motor transporta decisión y evidencia; el contexto aporta la política.

### P-06 — Transacción local antes que transacción distribuida

**Clasificación:** **A** · **[PA]**; consecuencia contable o física **C**.

**Patrón.** Cada contexto confirma sus invariantes en una transacción local. Luego publica un hecho o mensaje con correlación. CRM, OMS, WMS y ERP no deben intentar una transacción distribuida que confirme atómicamente una oportunidad, una entrega, un movimiento de stock y una factura.

```mermaid
sequenceDiagram
    participant U as Usuario/Canal
    participant O as Contexto dueño
    participant L as Registro local
    participant G as Gateway de integración
    participant C as Consumidor
    U->>O: Comando con idempotency key
    O->>L: Validar y confirmar invariantes locales
    L-->>O: Hecho confirmado
    O->>G: Mensaje de integración correlacionado
    G-->>C: Entrega al consumidor
    C-->>G: Aceptado o rechazado
    G-->>O: Estado de entrega/reintento
```

**Regla.** La consistencia es inmediata dentro de la autoridad local y puede ser eventual entre contextos. Si la integración falla, el estado visible es `pendiente/reintento/rechazado`, no una confirmación inventada.

**Riesgo.** Un mensaje recibido no otorga autoridad al consumidor. Si se necesita compensación, debe existir un proceso explícito; no se simula atomicidad con una cadena de llamadas síncronas.

### P-07 — Movimiento tipado, no signo genérico

**Clasificación:** **B** como estructura de operación; **C** para cada semántica.

**Problema.** “Entrada”, “salida”, “movimiento” y “transferencia” se repiten con significados incompatibles.

| Contexto | Movimiento significa | Evidencia fuente |
|---|---|---|
| Caja | entrada, egreso, retiro, devolución, base o traslado de dinero declarado | sesión, medio, importe, responsable y motivo |
| Pagos | movimiento de fondos y/o aplicación a obligaciones | cuenta, tercero, moneda, referencia y confirmación externa |
| WMS | cambio de cantidad/estado/ubicación de stock | origen, destino, lote/serie, operador y confirmación física |
| OMS | cambio de compromiso, asignación, cumplimiento o remanente | línea, versión, motivo y autoridad comercial |
| CRM | interacción o actividad, no movimiento monetario/físico | participante, resultado, próxima acción y consentimiento |

**Regla.** No compartir una fórmula basada en `signo + importe + fecha`. Un retiro de caja no reduce stock; una salida WMS no registra pago; una actividad CRM no confirma aceptación contractual.

**Contabilidad.** El ledger contable mantiene débitos y créditos según política aplicable; no toda operación de caja, WMS o CRM es automáticamente un asiento. Fase 1 ya separa operación, documento y efecto contable ([F1-ERP], secciones G–J).

**Riesgo.** Una microapp transversal llamada `Movimientos` sin subtipos y autoridad explícita termina mezclando efectivo, cuentas por pagar, stock y actividad comercial.

### P-08 — Documento, línea y linaje

**Clasificación:** **B** · **[PA]**; semántica de cada documento **C**.

**Patrón.** Un documento representa una intención, compromiso, observación, reconocimiento o corrección. La cabecera no debe ocultar la vida independiente de sus líneas. El linaje conecta sin transferir efectos:

```mermaid
flowchart LR
    I[Intención / solicitud] --> D[Documento versionado]
    D --> H[Hecho confirmado]
    H --> R[Resultado / saldo / estado]
    D --> E[Excepción]
    E --> A[Aprobación o decisión]
    A --> H
    H --> C[Corrección compensatoria]
    C -.->|referencia al original| H
```

**Reglas comunes.**

1. Toda línea identifica cantidad/unidad o valor aplicable, referencias y versión.
2. Una línea puede ejecutarse parcialmente y continuar con remanente.
3. Documento y hecho no son sinónimos: orden ≠ recepción; factura ≠ pago; pick list ≠ despacho; oportunidad ganada ≠ pedido.
4. Una corrección conserva el original, su motivo y el vínculo entre documentos.
5. El snapshot de condiciones acordadas se conserva junto al hecho que dependía de ellas.

**Riesgo.** Crear un `Document` universal con los mismos estados y validaciones sólo desplaza la ambigüedad. Lo reusable es el linaje y la evidencia, no el significado de `tipo_documento`.

### P-09 — Eventos empresariales y mensajes de integración

**Clasificación:** **A + E** · **[PA]**; EPCIS para intercambio físico **[EO]**.

**Distinción obligatoria.**

| Artefacto | Significado | Puede ser autoridad |
|---|---|---|
| Comando | Solicitud de acción | No; expresa intención |
| Evento de dominio | Hecho confirmado dentro del contexto | Sí, para su contexto |
| Mensaje de integración | Representación entregable a otro sistema | No; transporta un hecho o solicitud |
| Registro de auditoría | Evidencia de acción, cambio o acceso | No sustituye el hecho de negocio |
| Notificación | Aviso para una persona o sistema | No prueba ejecución |

Un evento candidato como `PickConfirmed`, `PaymentApplied` o `OpportunityWon` debe publicarse sólo después de la confirmación local y debe incluir tipo, ID del hecho, versión, actor/autoridad, timestamp del negocio, timestamp de registro, correlación, origen y esquema/versionado del mensaje.

**GS1.** EPCIS 2.0.1 es una opción de integración para visibilidad física y usa el contexto de qué, cuándo, dónde y por qué. No reemplaza el ledger WMS ni exige que los eventos CRM/ERP adopten vocabulario EPCIS.

**Riesgo.** Un evento “pedido enviado” puede ser sólo una notificación; una prueba de entrega externa puede llegar fuera de orden; un consumidor no debe fabricar `EntregaConfirmada` desde `PickingCompletado`.

### P-10 — Audit trail, evidencia y custodia

**Clasificación:** **A + B** · **[PA]**, alineable con ISO 9001:2026, ISO/IEC 27001/27002:2022 e ISO 19011:2026 **[EO]**.

**Patrón.** Separar tres capas:

1. **Auditoría técnica:** quién accedió, creó, modificó, aprobó, rechazó, reintentó o exportó.
2. **Evidencia de negocio:** comprobante, escaneo, conteo, aceptación, firma, extracto, POD o soporte.
3. **Hecho de dominio:** recepción, aplicación, devolución, pago, actividad o cambio confirmado.

Un registro mínimo debe poder responder: `quién`, `qué`, `cuándo`, `desde dónde`, `sobre qué versión`, `antes/después cuando corresponda`, `por qué`, `con qué evidencia`, `bajo qué política` y `qué correlación lo conecta.

**Inmutabilidad.** La recomendación arquitectónica es append-only o historial no reescribible para hechos confirmados y decisiones sensibles. ISO no se presenta como una exigencia de “tabla append-only” universal: retención, borrado, acceso, firma y custodia son **D/P** según riesgo y jurisdicción.

**Auditoría.** ISO 19011 guía el programa y los principios de auditoría; un audit log no constituye por sí solo una auditoría, una certificación ni evidencia suficiente de cumplimiento.

**Riesgo.** Registrar todo sin controlar lectura puede filtrar datos personales, secretos o información financiera. Auditoría y seguridad deben limitar acceso, retener lo necesario y detectar manipulación.

### P-11 — Identificadores internos, humanos y externos

**Clasificación:** **A + E** · **[PA]**; claves GS1 y códigos externos **[EO/E]**.

**Tres familias.**

| Familia | Propósito | Regla |
|---|---|---|
| ID interno estable | Referencia técnica de un objeto dentro del contexto | No cambiar por edición de nombre, sede o estado; no expone necesariamente significado. |
| Número humano | Operación, impresión, conversación o requisito documental | Formato, prefijo, secuencia, huecos, reinicio y vigencia son configuración D; no usarlo como única identidad técnica. |
| Identificador externo | Correlación con canal, banco, ERP, proveedor, GS1, transporte o autoridad fiscal | Conservar fuente, alcance, versión, fecha y unicidad; no asumir que dos sistemas comparten semántica. |

**Reglas.** La unicidad debe declararse por empresa, contexto, canal y periodo cuando aplique. Un reintento usa la misma clave de idempotencia; una nueva intención usa otra. GTIN, GLN o un número fiscal no deben imponerse como primary key interna.

**Riesgo.** Concatenar empresa+fecha+secuencia parece único hasta que hay importaciones, offline, multiempresa o reintentos. Un identificador externo repetido puede ser válido en dos fuentes distintas; la pareja `(source, external_id, scope)` suele ser más precisa que el valor aislado.

### P-12 — Corrección compensatoria, reversa y enmienda

**Clasificación:** **B** · **[PA]**; reglas de stock, contabilidad y fiscalidad **C/P**.

**Separar verbos.**

- **Cancelar:** impedir que una intención pendiente continúe; no borra hechos ya ejecutados.
- **Cerrar remanente:** aceptar que la cantidad pendiente no se ejecutará; no revierte lo entregado.
- **Reversar:** generar el efecto contrario de un hecho confirmado, vinculado al original.
- **Ajustar:** corregir una diferencia con motivo y aprobación según política.
- **Enmendar/versionar:** conservar el documento anterior y crear una versión autorizada.
- **Anular fiscalmente:** proceso externo/local que no debe inventar OMS o CRM.

```mermaid
flowchart TD
    H[Hecho confirmado] --> Q{¿Se puede cambiar sin perder evidencia?}
    Q -->|No| R[Crear reversa/ajuste/enmienda]
    Q -->|Sí, sólo si la política lo permite| V[Nueva versión con historial]
    R --> A[Validar autoridad y motivo]
    V --> A
    A --> C[Confirmar efecto compensatorio]
    C --> E[Publicar referencia al original]
```

**Regla.** El saldo resultante debe poder explicarse como original + hechos compensatorios, no como un valor editado sin historia. Fase 1 documenta cancelación/amendment en WMS y cierre/cancelación con documentos vinculados en OMS ([F1-WMS], [F1-OMS]).

**Riesgo.** Aplicar “soft delete” a una recepción, pago o asiento hace imposible distinguir error de fraude y rompe conciliaciones. La reversa correcta no siempre es simétrica: una factura, un stock vendido y una entrega externa requieren procedimientos diferentes.

### P-13 — Conciliación y correspondencia

**Clasificación:** **B** · **[PA]**; matching y saldos **C**; fuente bancaria/logística **E**.

**Patrón.** Comparar dos conjuntos de hechos y registrar explícitamente coincidencias, remanentes y diferencias. La relación puede ser 1:1, 1:N, N:1 o N:M; Fase 1 recoge esta capacidad en bancos y pagos ([F1-ERP], [F1-SOURCES], F04/F05 y O02).

| Paso | Resultado esperado |
|---|---|
| Importar/recibir fuente | Fuente, versión, periodo, cuenta y checksum o referencia |
| Normalizar | Moneda, unidad, zona horaria, identificadores y precisión explícitos |
| Proponer correspondencia | Regla, confianza, candidato y evidencia |
| Confirmar o rechazar | Actor, fecha, motivo y política |
| Mantener remanente | No crear un segundo pago/recepción para cubrir la diferencia |
| Resolver excepción | Hold, corrección, reversa, nota, recuento o reintento según contexto |

**Aplicaciones.** Extracto↔pagos; orden↔recepción↔factura; demanda↔picking; conteo↔saldo; mensaje↔hecho; entrega↔POD.

**Regla de seguridad.** Coincidir importe, fecha o texto no prueba identidad ni autorización. El auto-match debe estar limitado por política, riesgo, tolerancia y capacidad de reversa.

**Riesgo.** Llamar `reconciliado` a una línea sólo porque fue importada confunde recepción de datos con correspondencia confirmada.

### P-14 — Reserva, asignación y disponibilidad

**Clasificación:** **B** como capacidad; **C** en cada dominio; expiración y prioridad **D**.

**Separar conceptos.**

| Concepto | Autoridad | No significa |
|---|---|---|
| Promesa OMS | compromiso comercial de fecha/fuente | stock físico confirmado |
| Reserva WMS | cantidad elegible apartada para una demanda | picking o entrega |
| Asignación/tarea | trabajo o cantidad seleccionada para ejecutar | confirmación física |
| Compromiso financiero | presupuesto/obligación prevista | pago realizado |
| Autorización de pago | permiso o intento del canal financiero | fondos liquidados |

Una reserva debe tener alcance, cantidad/unidad, fuente, fecha de expiración, prioridad, motivo de liberación y comportamiento ante concurrencia. Reasignar o vencer una reserva produce un hecho auditable y puede exigir replanificación OMS.

**Riesgo.** Usar `reserved = true` para bloquear toda la operación provoca stock inmovilizado, promesas falsas y doble asignación. La política de reserva debe ser explícita por empresa, almacén, canal, producto y etapa.

### P-15 — Trazabilidad y procedencia

**Clasificación:** **A + B** · **[PA]**; GS1 para intercambio físico **[EO/E]**; retención legal **P**.

**Patrón.** Una cadena de trazabilidad permite responder de dónde provino un hecho, qué transformó, a quién se entregó, dónde ocurrió, cuándo, bajo qué documento y con qué evidencia. Se conserva el linaje entre:

`origen → documento → tarea → confirmación → evento → consumidor → corrección`.

Para WMS, la granularidad puede incluir SKU/UOM, lote, serie, vencimiento, unidad logística, ubicación, operador, dispositivo y estado. Para ERP, puede incluir cuenta, tercero, moneda, periodo, documento fuente, asiento, aplicación y extracto. Para OMS/CRM, incluye línea, snapshot, aceptación, actividad, cambio y responsable.

**GS1 EPCIS.** Si se integra con socios, mapear `qué/cuándo/dónde/por qué` a EPCIS y conservar la identidad GS1 apropiada. Si el hecho es interno, el modelo interno puede ser más amplio; no debe degradarse para encajar todos los procesos en un estándar externo.

**Riesgo.** Trazabilidad no es sólo “tener un log”: requiere identidad, relaciones, continuidad, acceso y capacidad de reconstrucción. Un QR o foto no prueba por sí solo entrega, pago, autorización o autenticidad.

### P-16 — Versionado y vigencia

**Clasificación:** **B** · **[PA]**; campos y periodos **D/C**.

**Patrón.** Versionar lo que cambia el significado o la decisión: pedido, línea, cotización, condiciones, precio, dirección, política, layout, reglas de aprobación, esquema de mensaje y configuración. Conservar `valid_from`, `valid_to` o equivalente conceptual cuando el dato deba reconstruirse históricamente.

**Snapshot obligatorio cuando corresponda.** Un hecho debe conservar la versión de condiciones que evaluó: precio acordado, dirección de entrega, UOM, política de tolerancia, rol aprobador y documento externo. El maestro vigente puede cambiar sin alterar el hecho histórico.

**Regla.** Una edición posterior a una ejecución debe crear una nueva versión, una compensación o una excepción; nunca mutar silenciosamente la base que ya fue aprobada.

**Riesgo.** Versionar cada campo sin política crea ruido y hace imposible saber qué versión fue efectiva. No versionar precios, aprobaciones, permisos o esquemas de integración destruye reproducibilidad.

### P-17 — Idempotencia, deduplicación y concurrencia

**Clasificación:** **A + E** · **[PA]**, aplicado a reglas locales **C**.

**Patrón.** Una misma intención, mensaje o confirmación repetida debe producir el mismo resultado observable sin duplicar hecho, stock, pago, factura, tarea o auditoría de negocio.

**Contrato mínimo:**

- `idempotency_key` de la intención o mensaje;
- `source` y `source_scope`;
- correlación y versión esperada;
- resultado original reutilizable en reintentos;
- ventana o retención de deduplicación;
- estado `accepted`, `rejected`, `processing`, `retrying` o `dead-letter`;
- control de concurrencia y conflicto explícito.

**Concurrencia.** Antes de confirmar picking, ajuste, aplicación de pago o cambio de pedido se revalidan saldo, estado, versión y autorización. Si dos actores compiten, se rechaza o se deriva a excepción; no se sobrescribe el primero silenciosamente.

**Riesgo.** La idempotencia del transporte no garantiza idempotencia del negocio. Una clave única global puede colisionar entre canales; una clave sólo por payload permite repetir una acción legítima distinta.

### P-18 — Excepción como trabajo gobernado

**Clasificación:** **B** · **[PA]**; tipo, umbral y SLA **C/D**.

**Patrón.** Una discrepancia no es un `error = true`; es un caso con tipo, severidad, contexto, dueño, estado, vencimiento, evidencia, decisión y resolución. Ejemplos:

| Excepción | Contexto dueño | Tratamientos posibles |
|---|---|---|
| Hold por crédito/dirección | OMS/ERP | corregir datos, aprobar liberación, cancelar o replanificar |
| Short pick/daño/lote incorrecto | WMS | reasignar, cuarentena, sustitución autorizada, devolución |
| Diferencia de conteo | WMS | recuento, investigación, ajuste aprobado |
| Factura fuera de tolerancia | ERP | corregir documento, hold, excepción aprobada, reversa |
| Pago no identificado | ERP/banco | mantener no asignado, solicitar evidencia, conciliar |
| Duplicado de lead/contacto | CRM | revisión de identidad, fusión autorizada, mantener separados |
| Mensaje duplicado o fuera de orden | Gateway/contexto | deduplicar, reordenar por regla, reconciliar |

**Bandeja común, remedios locales.** Puede existir una bandeja transversal para buscar y asignar casos, pero el tratamiento debe volver al contexto dueño. Una aprobación genérica no convierte una discrepancia WMS en recepción válida ni un hold OMS en pago.

**Riesgo.** Autoresolver toda excepción bajo una tolerancia numérica oculta fraude, mala unidad, lote incorrecto, cliente equivocado o falta de autoridad.

### P-19 — Configuración como dato versionado, no como verdad del dominio

**Clasificación:** **D** · **[PA]**, con fuentes externas **E**.

**Configuraciones típicas:** estados permitidos, roles, umbrales, tolerancias, secuencias, medios de pago, calendarios, ubicaciones, prioridades, FEFO/FIFO, reglas de reserva, aprobación, retención, reintentos, timeout, campos obligatorios y política de devoluciones.

**Reglas.** Cada configuración tiene dueño, alcance, versión, vigencia, motivo de cambio y efecto previsto. El valor efectivo debe poder reconstruirse cuando se aprobó una orden, conteo, factura, pago o excepción.

**Riesgo.** Presentar la configuración de Dynamics, ERPNext, Oracle o SAP como estándar de HOLAMIGO copia decisiones comerciales de un producto. Los documentos de proveedor de Fase 1 son evidencia [PV], no autoridad normativa.

## 4. Límites entre lo común y lo específico

| Tema parecido | Contrato común reutilizable | Regla que permanece local |
|---|---|---|
| Cliente/contraparte | ID, referencia, snapshot y ownership | relación CRM, condiciones OMS, tercero financiero ERP |
| Producto | identidad, UOM y referencias externas | precio OMS, lote/serie WMS, costo/impuesto ERP, interés CRM |
| Estado | transición trazable y vista compuesta | conjunto de estados y guardas por contexto |
| Aprobación | solicitud, actor, decisión, motivo y evidencia | qué se aprueba, umbral y efecto |
| Movimiento | actor, timestamp, referencia, unidad/importe cuando aplique | dinero, stock, compromiso, actividad o asiento |
| Entrega | vínculo y evidencia de una transferencia/resultado | despacho WMS, entrega TMS, cumplimiento OMS, factura ERP |
| Reserva | cantidad/alcance, expiración, prioridad y release | promesa OMS, stock WMS, presupuesto ERP |
| Excepción | tipo, dueño, severidad, SLA, resolución | remedio y autorización del dominio |
| Auditoría | historial, correlación, evidencia, acceso y retención declarados | obligación legal, soporte fiscal, disposición de datos |

## 5. Escenario transversal de prueba

Este escenario no es un requisito ya aprobado; es una prueba de límites derivada de [F1-COMP], sección 8.

Una distribuidora registra en CRM una recompra. OMS acepta 15 cajas: promete 10 para hoy y cinco para mañana. WMS prepara y despacha 10, reporta short pick de cinco y conserva la evidencia de operador, ubicación y lote. ERP factura 10 según política y aplica un pago parcial. El cliente devuelve una caja dañada; OMS autoriza el retorno, WMS recibe e inspecciona, y ERP procesa el efecto financiero que corresponda.

El diseño común debe conservar simultáneamente:

- actividad y aceptación CRM, sin convertirlas en pago;
- snapshot de condiciones y pedido original OMS;
- cambio o remanente versionado;
- reserva/asignación separada de cantidad física confirmada;
- 10 unidades despachadas y cinco faltantes, sin inventar entrega total;
- factura parcial y pago aplicado, sin inferirlos desde despacho;
- devolución autorizada, recepción física, inspección, disposición y eventual crédito como hechos separados;
- mensajes idempotentes, correlación, auditoría y excepciones reintentables.

Si el modelo sólo tiene `pedido.completado`, `stock`, `pago` y `cliente`, falló la separación de dominios.

## 6. Riesgos de generalización y controles

| Riesgo | Por qué ocurre | Control recomendado |
|---|---|---|
| Mega-agregado común | Se confunde referencia con autoridad | Contratos mínimos, ownership y snapshots. |
| Enum universal de estados | Se copian estados de proveedores | Máquinas por dimensión y tabla de transición local. |
| “Movimiento” genérico | Se modela sólo signo/importe | Tipo semántico, contexto, unidad y evidencia. |
| Aprobación sin política | Se cree que aprobar valida el dominio | El contexto evalúa invariantes; aprobación sólo decide la excepción. |
| Evento antes del commit | Se anuncia una intención como hecho | Publicar después de confirmar; reintentar con idempotencia. |
| Auto-match por importe | Se asume que igualdad prueba identidad | Reglas de contexto, tolerancias, muestra y revisión. |
| Soft delete de hechos | Se prioriza CRUD sobre trazabilidad | Reversa/enmienda/ajuste con linaje. |
| ID externo como primary key | Se ignora multiempresa y múltiples fuentes | ID interno estable + `(source, external_id, scope)`. |
| Auditoría sin seguridad | El log contiene datos sensibles | Acceso mínimo, monitoreo, retención y protección contra manipulación. |
| Estándar usado como checklist | Se confunde orientación con cumplimiento | Declarar alcance, versión, aplicabilidad y evidencia pendiente. |
| Microapp = microservicio | Se extrae despliegue antes de entender límites | Separar primero lenguaje e invariantes; decidir despliegue por volumen y autonomía. |

## 7. Decisiones y pendientes para HOLAMIGO CORE

### Decisiones analíticas propuestas

- Adoptar contratos de referencia, audit trail, linaje, correlación e idempotencia como capacidades transversales.
- Mantener ciclos y máquinas de estado independientes por dimensión.
- Tratar aprobación, reconciliación y excepciones como capacidades reutilizables con políticas provistas por cada contexto.
- Usar BPMN para comunicación de procesos, APQC PCF para inventario/taxonomía y GS1/EPCIS sólo cuando una integración física lo requiera.
- Separar el ledger contable de los registros operativos; la existencia de una microapp de caja no implica construir un ERP contable completo.
- Preferir transacciones locales y mensajes idempotentes a una transacción distribuida entre CRM/OMS/WMS/ERP.

### Pendientes críticos

- Autoridad efectiva de empresa, sede, persona/organización, tercero financiero, producto, stock y documento fiscal.
- Política colombiana vigente para factura electrónica, notas, retenciones, firma, conservación, protección de datos y evidencia.
- Marco contable que aplicará cada empresa: normativa local, IFRS completas o IFRS para PYMES; fecha de transición a IFRS 18 o tercera edición IFRS para PYMES si corresponde.
- Alcance de certificación o alineación con ISO 9001, ISO/IEC 27001 y programa de auditoría basado en ISO 19011.
- Identificadores GS1 que realmente poseen las contrapartes y si se requiere EPCIS/CBV, EDI, banco, transporte o DIAN.
- Retención, anonimización, supresión, cifrado, segregación de funciones y acceso por finalidad.
- Estados, tolerancias, umbrales, vigencias, numeración, reservas, reintentos, dead-letter, operación offline y orden eventual.
- Qué eventos son internos, cuáles se publican y qué sistema es autoridad cuando hay conflicto.

## 8. Fuentes primarias consultadas y reutilizadas

### Fuentes de Fase 1

- [F1-ERP — investigación ERP](../research/01-ERP.md)
- [F1-WMS — investigación WMS](../research/02-WMS.md)
- [F1-OMS — investigación OMS](../research/03-OMS.md)
- [F1-CRM — investigación CRM](../research/04-CRM.md)
- [F1-COMP — análisis comparativo](../research/05-COMPARATIVE-ANALYSIS.md)
- [F1-SOURCES — índice consolidado](../research/06-SOURCES.md)

### Estándares y marcos oficiales

- [APQC Process Frameworks — PCF Cross-Industry 8.0](https://www.apqc.org/process-frameworks)
- [APQC PCF FAQ — proceso, capacidad y versión 8.0](https://www.apqc.org/process-frameworks/pcf-faqs)
- [APQC PCF Business Rules](https://www.apqc.org/sites/default/files/files/PCF%20Collateral/PCF%20Business%20Rules.pdf)
- [GS1 Standards Repository](https://ref.gs1.org/standards/)
- [GS1 General Specifications 26.0.0](https://ref.gs1.org/standards/genspecs/26.0.0/)
- [GS1 EPCIS / CBV artefacts — EPCIS 2.0.1 y CBV 2.0.0](https://ref.gs1.org/standards/epcis/artefacts)
- [GS1 EPCIS 2.0](https://ref.gs1.org/standards/epcis/2.0.0/)
- [GS1 Global Traceability Standard 2.0.0](https://ref.gs1.org/standards/global-traceability/)
- [OMG — BPMN 2.0.2](https://www.omg.org/spec/BPMN/2.0.2/)
- [OMG Specifications Catalog — BPMN e ISO 19510:2013](https://www.omg.org/spec)
- [ISO 9001:2026 — Quality management systems](https://www.iso.org/standard/9001)
- [IFRS Conceptual Framework for Financial Reporting, revisión 2018](https://www.ifrs.org/issued-standards/list-of-standards/conceptual-framework/)
- [IFRS 18 — Primary Financial Statements](https://www.ifrs.org/projects/completed-projects/2024/primary-financial-statements/)
- [IFRS for SMEs — tercera edición 2025](https://www.ifrs.org/issued-standards/ifrs-for-smes/)
- [ISO/IEC 27001:2022 — ISMS requirements](https://www.iso.org/standard/27001)
- [ISO/IEC 27002:2022 — Information security controls](https://www.iso.org/standard/75652.html)
- [NIST Cybersecurity Framework 2.0](https://www.nist.gov/publications/nist-cybersecurity-framework-csf-20)
- [ISO 19011:2026 — Guidelines for auditing management systems](https://www.iso.org/standard/19011)

### Fuentes de proveedor reutilizadas con etiqueta [PV]

Las fuentes de proveedor de Fase 1 se mantienen en [F1-SOURCES](../research/06-SOURCES.md). Sus capacidades se reutilizan sólo como casos observados: ERPNext para documentos y parcialidades; Microsoft Dynamics 365 para holds, matching, trabajo WMS y conciliación; Oracle Fusion para estados, restricciones y compensación de pedidos; SAP para procesos EWM y devoluciones. Ninguna de esas implementaciones es un estándar oficial de HOLAMIGO.

## 9. Nota de alcance

Este documento propone un lenguaje de diseño y una base de patrones; no declara conformidad con ISO, GS1, IFRS, NIST, BPMN ni requisitos colombianos. La conformidad, aplicabilidad y evidencia deben verificarse por organización, jurisdicción, versión, contrato y proceso.
