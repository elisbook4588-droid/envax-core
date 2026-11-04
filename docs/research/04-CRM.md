# HOLAMIGO CORE · Fase 1 · 04 — CRM

**Alcance exclusivo:** clientes, contactos, prospectos, oportunidades, historial, actividades y seguimiento comercial.  
**Corte de investigación:** 2026-11-03. **Naturaleza:** investigación de dominio, no diseño de Laravel ni especificación de implementación.  
**Convenciones:** **[D]** capacidad o definición documentada por una fuente; **[A]** abstracción/recomendación para HOLAMIGO; **[P] Pendiente de verificación** mediante entrevistas, normativa aplicable o pruebas sobre una versión concreta.

## Síntesis ejecutiva

CRM es el contexto que administra relaciones y trabajo comercial antes, durante y después de una venta. No debe confundirse con contabilidad, inventario ni ejecución del pedido. La documentación de [ERPNext CRM](https://docs.frappe.io/erpnext/CRM) separa `Lead`, `Opportunity`, `Customer`, `Contact`, `Address`, `Quotation` y `Sales Order`; [Dynamics 365 Sales](https://learn.microsoft.com/en-us/dynamics365/sales/overview) organiza cuentas, contactos, leads, oportunidades y actividades; [SAP Sales Cloud](https://help.sap.com/docs/sap-cloud-for-customer/intelligent-sales-add-on-for-sap-sales-cloud-b4bb2e0a5bec4458a22bb0da507eb906/create-opportunities) y [Oracle Fusion Sales](https://docs.oracle.com/en/cloud/saas/sales/oasal/overview-of-opportunities.html) documentan oportunidades, actividades y etapas.

**Descubrimiento de dominio [A]:** una organización/cliente comercial, una persona de contacto, una intención de compra, una actividad y una factura son objetos distintos. CRM conserva el contexto de la relación; OMS/ERP conserva el pedido, el cumplimiento y el saldo. No se debe inferir una función particular de proveedor como regla general del negocio.

## A. Objetivos y problemas que resuelve

| Problema | Respuesta CRM | Tipo |
|---|---|---|
| Datos de empresas y personas dispersos | Cuenta/cliente, contactos, direcciones y relaciones | [D] + [A] |
| Seguimientos olvidados | Actividades, responsable, vencimiento y próxima acción | [D] |
| Pipeline inflado con consultas no calificadas | Separar lead de oportunidad y exigir criterios de calificación | [D] + [A] |
| Falta de contexto al cambiar de vendedor | Historial compartido con autoría y relación al registro | [D] |
| Forecast poco confiable | Etapa, importe, probabilidad y fecha estimada de cierre | [D] |
| No se aprende de negocios perdidos | Motivo de pérdida, competidor y observaciones | [D] |
| Se confunde relación comercial con dinero cobrado | Referenciar pedidos/facturas desde CRM sin duplicar el libro mayor | [A] |

## B. Empresas y situaciones de uso

**[A, inferencia a partir de procesos documentados]:** distribuidores B2B, mayoristas, fabricantes con vendedores de campo, servicios técnicos, ventas consultivas y retail con clientes recurrentes pueden usar CRM, pero no necesitan el mismo embudo. Un distribuidor con recompra frecuente prioriza cartera, contactos, visita y próxima reposición; una venta consultiva prioriza descubrimiento, propuesta, negociación y forecast.

El [APQC Process Classification Framework](https://www.apqc.org/process-frameworks/pcf-faqs) sirve como lenguaje común para estandarizar procesos, mapas e indicadores; no es una receta ni demuestra cómo opera una empresa concreta. Su categoría pública de referencia incluye “Market and Sell Products and Services” y “Manage Customer Service” ([resumen APQC](https://www.apqc.org/sites/default/files/files/PCF%20One-Pager%20March%202016.pdf)).

## C. Roles y responsabilidades

| Rol | Responsabilidad CRM | Límite explícito [A] |
|---|---|---|
| Captación/comercial interno | Crear lead, registrar origen, calificar y agendar | No aprueba crédito ni confirma despacho |
| Vendedor de campo | Visitas, llamadas, oportunidades y compromisos | No altera stock ni factura |
| Ejecutivo de cuenta | Mantener cuenta, contactos, oportunidades y recompra | No reemplaza al responsable financiero |
| Supervisor comercial | Asignar cartera, revisar pipeline y calidad de datos | No borra la autoría histórica |
| Atención/posventa | Consultar historial, registrar solicitudes y seguimiento | No convierte una queja en devolución automáticamente |
| Marketing/analítica | Segmentar, medir origen y conversión | Acceso sujeto a finalidad y permisos [P] |
| Administrador CRM | Configurar etapas, campos, permisos, asignaciones y reglas | No obtiene autorización financiera por defecto |

Los nombres y permisos concretos son de cada producto: Dynamics documenta roles de administrador/vendedor para la gestión de oportunidades ([Microsoft](https://learn.microsoft.com/en-us/dynamics365/sales/opportunity-management-overview)); SAP documenta asignación de propietario y equipos de ventas ([SAP](https://help.sap.com/docs/CX_NG_SALES/ea5ff8b9460a43cb8765a3c07d3421fe/995f549f453148588e8ab561e4fea875.html)). La tabla anterior es un mapa de responsabilidades para HOLAMIGO, no una copia de esos roles.

## D. Procesos y subprocesos

### D1. Captura → calificación → oportunidad → pedido

```mermaid
flowchart LR
    A[Capturar prospecto] --> B[Buscar duplicados]
    B --> C[Asignar responsable]
    C --> D[Contactar y calificar]
    D --> E{¿Potencial real?}
    E -->|No| F[Nutrir o descalificar con motivo]
    E -->|Sí| G[Abrir oportunidad]
    G --> H[Descubrir necesidad / proponer]
    H --> I{¿Decisión?}
    I -->|No| J[Perdida / seguimiento futuro]
    I -->|Sí| K[Cotización o pedido en OMS]
    K --> L[Seguimiento posventa]
```

**[D]** ERPNext describe el recorrido Lead → Opportunity → Quotation → Customer/Sales Order, pero también permite crear una oportunidad para un cliente existente; no es una secuencia obligatoria ([ERPNext CRM](https://docs.frappe.io/erpnext/CRM), [Opportunity](https://docs.frappe.io/erpnext/opportunity)). Dynamics permite calificar un lead y asociar/crear cuenta, contacto y oportunidad ([Microsoft](https://learn.microsoft.com/en-us/dynamics365/sales/qualify-lead-convert-opportunity-sales)). SAP permite identificar cuenta/contacto y convertir a oportunidad ([SAP PDF](https://help.sap.com/doc/41fddcfe2a0c4e009fb5d08ec8bf5620/CSS_SHIP/en-US/CX_NG_CSS_SalesMobileApps_1.pdf)).

### D2. Cuenta, cliente y red de contactos

Una cuenta/organización puede tener múltiples personas, funciones, sedes y oportunidades. El modelo de contacto varía por proveedor: ERPNext permite vincular una persona a más de una parte comercial ([ERPNext Contact](https://docs.frappe.io/erpnext/contact)); Dynamics documenta un contacto asociado a una sola cuenta a la vez ([Microsoft Accounts and contacts](https://learn.microsoft.com/en-us/dynamics365/sales/accounts-contacts)); SAP permite añadir contactos y miembros del equipo a una oportunidad ([SAP](https://help.sap.com/docs/CX_NG_SALES/ea5ff8b9460a43cb8765a3c07d3421fe/995f549f453148588e8ab561e4fea875.html)).

**Decisión de modelado [A]:** HOLAMIGO debe separar `Persona`, `Organización/Cuenta`, `Relación persona–cuenta` y `Cliente transaccional`. **[P]** Falta validar si una persona puede representar legalmente varias empresas, cómo se identifica una sede y cuándo una sucursal es una parte contable independiente.

### D3. Trabajo comercial y seguimiento

1. Revisar cartera, oportunidades activas y tareas vencidas.
2. Contactar por llamada, correo, visita, reunión u otro canal autorizado.
3. Registrar qué ocurrió, quién participó, resultado y próxima acción.
4. Asignar responsable y fecha; completar, reprogramar o cancelar con motivo.
5. Consultar la línea temporal autorizada antes de volver a contactar.

Dynamics registra email, cita, llamada, nota y tarea en la timeline ([Microsoft timeline](https://learn.microsoft.com/en-us/dynamics365/sales/timeline-activities)); Oracle documenta agenda, tareas, informes de llamada y delegación ([Oracle activities](https://docs.oracle.com/en/cloud/saas/sales/oasal/overview-of-activities.html)). Registrar una actividad **no** crea un pedido ni prueba que el cliente haya aceptado una oferta [A].

### D4. Operación recurrente B2B [A]

Consultar compras autorizadas → detectar posible recompra → registrar contacto/visita → crear oportunidad o tarea → preparar propuesta → enviar a OMS cuando exista aceptación explícita → enlazar el pedido y continuar seguimiento. La frecuencia, productos habituales y alertas automáticas son **Pendientes de verificación** con el negocio.

## E. Funciones: operacional vs. analítico

### E1. CRM operacional

- Maestros de cuentas/clientes, contactos, direcciones y relaciones.
- Captura, asignación, deduplicación y calificación de leads.
- Oportunidades, etapas, productos, importe, probabilidad y fecha objetivo.
- Actividades, agenda, tareas, llamadas, reuniones, notas, correo y adjuntos.
- Próxima acción, recordatorios, reasignación y trazabilidad.
- Referencias a cotizaciones, pedidos, facturas, casos y campañas.

Estas capacidades están documentadas, con diferencias, en [ERPNext CRM](https://docs.frappe.io/erpnext/CRM), [Dynamics activities](https://learn.microsoft.com/en-us/dynamics365/sales/manage-activities), [SAP opportunities](https://help.sap.com/docs/sap-cloud-for-customer/intelligent-sales-add-on-for-sap-sales-cloud-b4bb2e0a5bec4458a22bb0da507eb906/create-opportunities) y [Oracle opportunities](https://docs.oracle.com/en/cloud/saas/sales/oasal/overview-of-opportunities.html).

### E2. CRM analítico

- Pipeline por etapa, vendedor, territorio, origen y fecha.
- Conversión lead → oportunidad → ganada/pedido.
- Tiempo hasta primera respuesta y tiempo en etapa.
- Cobertura, valor ponderado por probabilidad y envejecimiento.
- Actividades cumplidas, vencidas, frecuencia de contacto y próxima acción.
- Razones de pérdida, competidores y rendimiento de campañas.
- Calidad de datos: duplicados, campos faltantes, oportunidades estancadas.

Dynamics documenta KPIs de relación basados en historial de actividades ([relationship analytics](https://learn.microsoft.com/en-us/dynamics365/sales/relationship-analytics-overview)); ERPNext documenta métricas de oportunidad como minutos a primera respuesta y análisis de pérdidas ([ERPNext Opportunity](https://docs.frappe.io/erpnext/opportunity)). **[A]** Los indicadores deben definirse como métricas de negocio de HOLAMIGO, no copiar dashboards de un proveedor. **[P]** Validar fórmulas, ventanas de tiempo, moneda y tratamiento de oportunidades sin importe.

## F. Entidades empresariales

| Entidad | Significado | No confundir con |
|---|---|---|
| Lead/prospecto | Interés aún no calificado | Cliente transaccional |
| Organización/cuenta | Empresa o grupo con el que se relaciona el negocio | Persona de contacto |
| Persona/contacto | Individuo, cargo, canales y relación | Usuario del sistema |
| Cliente comercial | Parte reutilizable para vender y/o facturar | Lead temprano |
| Relación persona–cuenta | Papel, vigencia y contexto de una persona en una organización | Duplicación de la persona |
| Oportunidad | Negocio potencial con valor, etapa y fecha | Pedido confirmado |
| Etapa | Paso del proceso comercial | Estado de despacho |
| Actividad | Interacción o acción planificada/realizada | Nota sin contexto |
| Cotización | Oferta comercial versionada | Oportunidad |
| Campaña/origen | Fuente de captación o iniciativa | Probabilidad de cierre |
| Historial | Hechos, cambios, actividades y vínculos | Copia editable del libro mayor |

## G. Documentos y registros

- Ficha de lead: origen, organización candidata, contacto, necesidad, responsable, estado y motivo de descarte.
- Ficha de cuenta/cliente: identidad comercial, direcciones, contactos, responsable, segmento y referencias transaccionales.
- Ficha de contacto: nombre, cargo, teléfonos, email, relación vigente y preferencias de comunicación **[P]**.
- Ficha de oportunidad: origen, cuenta/contacto, productos, importe, moneda, probabilidad, etapa, cierre previsto, competidores y pérdida.
- Actividad: tipo, asunto, fecha programada/real, responsable, participantes, resultado, próxima acción, adjuntos y autoría.
- Historial: línea temporal inmutable o auditable de cambios y actividades; links de solo lectura a cotización, pedido, factura o caso.
- Consentimiento/restricción de contacto: finalidades, canal, evidencia, vigencia y revocación **[P: validar jurisdicción]**.

## H. Operaciones y transacciones

**Operaciones CRM [A]:** crear, buscar, fusionar bajo autorización, asignar, contactar, registrar actividad, calificar, descalificar, abrir/cambiar/cerrar oportunidad, programar seguimiento, relacionar cotización/pedido, reasignar cartera y consultar historial.

| Hecho | Significa | No significa |
|---|---|---|
| Lead calificado | Potencial suficiente para seguimiento | Venta realizada |
| Oportunidad ganada | Resultado comercial positivo | Pago conciliado |
| Cotización activa | Oferta vigente para presentar | Stock reservado |
| Actividad completada | Interacción/acción registrada | Aceptación del cliente |
| Cliente creado | Parte disponible para transaccionar | Crédito aprobado |

**Eventos conceptuales HOLAMIGO [A]:** `ProspectoCapturado`, `ProspectoCalificado`, `ContactoVinculado`, `OportunidadAbierta`, `OportunidadGanada`, `ActividadRegistrada`, `SeguimientoProgramado`, `PreferenciaActualizada`. No son eventos ni APIs de los proveedores.

## I. Estados y ciclos de vida

ERPNext documenta estados de lead y oportunidad, seguimiento, auto-cierre y razones de pérdida ([Lead](https://docs.frappe.io/erpnext/lead), [Opportunity](https://docs.frappe.io/erpnext/opportunity), [CRM Settings](https://docs.frappe.io/erpnext/crm_settings)). Dynamics documenta etapas `Qualify`, `Develop`, `Propose`, `Close`, además de cierre ganado/perdido ([Microsoft stages](https://learn.microsoft.com/en-us/dynamics365/sales/move-opportunity-stages)). SAP muestra oportunidades por fase/estado y permite `won`, `lost` o `in progress` ([SAP](https://help.sap.com/docs/sap-cloud-for-customer/intelligent-sales-add-on-for-sap-sales-cloud-b4bb2e0a5bec4458a22bb0da507eb906/create-opportunities)).

**Modelo conceptual HOLAMIGO [A]:**

```mermaid
stateDiagram-v2
    [*] --> Abierta
    Abierta --> EnDesarrollo
    EnDesarrollo --> Propuesta
    Propuesta --> Negociacion
    Negociacion --> Ganada
    Negociacion --> Perdida
    EnDesarrollo --> Perdida
    Ganada --> [*]
    Perdida --> [*]
```

Mantener ejes separados: estado del lead, estado de la oportunidad, estado de la actividad y estado de la cuenta/contacto. `No contactar` es una restricción de comunicación, no necesariamente una oportunidad perdida [A].

## J. Validaciones y reglas

1. Buscar posibles duplicados por identidad legal, email, teléfono y organización; no fusionar automáticamente por coincidencia débil [A].
2. Una persona puede tener varias relaciones solo si el modelo y la política lo permiten; la cardinalidad es específica de proveedor [D/P].
3. Una oportunidad debe tener responsable, cuenta o contacto, etapa y próximo paso; importe/probabilidad pueden ser obligatorios según política [A].
4. Una oportunidad ganada requiere criterio documentado; no crea pedido ni pago por sí sola [A].
5. Una cotización aceptada conserva versión y evidencia; no se sobrescribe el documento enviado [A].
6. Una actividad debe distinguir planificada, completada, cancelada y reprogramada, con autoría y fecha [D/A].
7. La asignación automática debe ser auditable y no equivale a propiedad perpetua de la cuenta; SAP documenta reglas de ruteo configurables ([SAP lead routing](https://help.sap.com/docs/help/23ec04ee830846958605622f27ff5c3d/568c91c0b05049e58870220dcf555eae.html)).
8. `No contactar`, consentimiento, retención, exportación y supresión son **Pendientes de verificación** legal y operativa.
9. El acceso a historial y datos personales debe respetar rol, territorio, equipo y finalidad **[P]**.

## K. Excepciones

| Excepción | Tratamiento recomendado [A] |
|---|---|
| Lead duplicado | Advertir, revisar identidad y fusionar solo con permiso |
| Teléfono compartido | Mantener personas distintas y relacionarlas con la cuenta |
| Vendedor se retira | Reasignar cartera sin reescribir autoría histórica |
| Oportunidad sin respuesta | Recordar, reprogramar o cerrar con motivo; no auto-cerrar sin política |
| Ganada sin pedido | Conservar resultado comercial y solicitar datos/aceptación para OMS |
| Cambio de razón social/NIT | Validar identidad legal y continuidad de documentos; **[P]** |
| Contacto desactivado | Preservar historial permitido y evitar nuevas comunicaciones |
| Reclamo de despacho | Crear caso/seguimiento y consultar OMS; no ajustar stock desde CRM |
| Cotización modificada tras envío | Crear revisión nueva y conservar la anterior |

## L. Integraciones y límites de contexto

```mermaid
flowchart LR
    CRM[CRM: cuenta, contacto, oportunidad, actividad] -->|aceptación / referencia| OMS[OMS: pedido y cumplimiento]
    OMS -->|estado, pedido, recompra| CRM
    ERP[ERP: factura, saldo, crédito] -->|resumen autorizado| CRM
    CRM -->|caso / seguimiento| CS[Atención y posventa]
    MKT[Marketing/campañas] -->|origen y respuestas| CRM
```

- **CRM → OMS/ERP:** cuenta, contacto, dirección y contexto comercial; la creación de pedido exige aceptación y reglas del dominio de pedidos [A].
- **OMS/ERP → CRM:** referencias y estado de pedido/factura; CRM no mantiene un saldo contable paralelo [A].
- **Marketing → CRM:** fuente, campaña, respuesta y consentimiento; **[P]** validar integración y finalidad.
- **Correo/calendario:** actividades y sincronización dependen de configuración/licencia del proveedor; no asumir equivalencia [D/P].
- **Atención:** casos y actividades pueden existir sin oportunidad ni pedido [A].

## M. Configuración y particularidades de proveedores

| Proveedor | Particularidad documentada | Límite de generalización |
|---|---|---|
| ERPNext | Lead/Contact/Customer separados; auto-creación de contacto, duplicados por email, auto-cierre y copia de comunicaciones son configurables ([CRM Settings](https://docs.frappe.io/erpnext/crm_settings)) | La documentación actual advierte que el módulo ERPNext CRM está programado para retirarse en v17 y recomienda evaluar Frappe CRM; verificar versión objetivo |
| Microsoft Dynamics 365 Sales | Cualificación, cuentas/contactos/oportunidades, etapas, activities/timeline, KPIs y conversión a quote/order/invoice ([Sales transactions](https://learn.microsoft.com/en-us/dynamics365/sales/sales-transactions)) | Experiencia, licencias, roles y features pueden variar por app y configuración |
| Oracle Fusion Sales | Métodos de venta, etapas, oportunidades, actividades y recomendaciones/seguimiento documentados en Sales Automation ([Oracle guide](https://docs.oracle.com/cd/G24923_01/trans/F77845-23/implementing-sales.pdf)) | Revisar edición, versión y módulos contratados |
| SAP Sales Cloud | Cuentas, historial de ventas/actividad, fases, contactos y equipo; ruteo de leads configurable ([SAP accounts](https://help.sap.com/docs/CX_CNS_ESM/f1437ed0c63b464983503b1a1dc6af8a/7fffce52cb6f490f8f9e6ee6fc0b6a7d.html)) | Las pantallas, OData, licencias y versión Cloud no definen el dominio HOLAMIGO |

## N. Lógica propia requerida en HOLAMIGO [A]

1. **Identidad comercial/fiscal:** edición del contacto nunca debe reescribir documentos fiscales; definir dueño de cada dato.
2. **Relación persona–cuenta:** soportar cargo, vigencia, rol de decisión y múltiples relaciones si el negocio lo confirma.
3. **Ficha B2B austera:** cartera, contactos, dirección, productos frecuentes, última interacción y próxima acción.
4. **Motor de seguimiento explicable:** reglas por fecha de última compra, actividad vencida o compromiso; no venderlo como IA sin evidencia.
5. **Recompra con aceptación:** sugerir o abrir una tarea/oportunidad; no crear pedido firme automáticamente.
6. **Historial auditable:** conservar autoría, versiones, cambios y vínculos sin borrar hechos.
7. **Permisos y privacidad:** no contactar, consentimiento, acceso por equipo y retención requieren decisión legal/negocio **[P]**.
8. **Puente CRM–OMS–ERP:** lectura de estados y referencias, con un solo dueño de cada transacción.

## Modelo de límites DDD y escenario de prueba

| Contexto candidato | Es responsable de | No debe decidir |
|---|---|---|
| Relaciones comerciales | cuentas, contactos, relaciones e historial | saldo, stock o despacho |
| Prospección/oportunidades | lead, etapa, forecast y resultado | factura o pago |
| Actividades/seguimiento | agenda, interacción y próxima acción | aceptación contractual sin evidencia |
| OMS/ERP referenciado | pedido, cumplimiento, factura y crédito | — |

**Escenario hipotético:** una distribuidora tiene una organización con dueño, comprador y auxiliar de cuentas por pagar. El comprador solicita reposición; el vendedor registra la llamada y una oportunidad; el pedido aceptado se crea en OMS; ERP factura a la razón social; un cambio posterior de teléfono del comprador no modifica el pedido ni la factura. Este escenario prueba la separación entre persona, cuenta, intención, pedido y documento financiero [A].

## Pendientes de verificación

- ¿El negocio trabaja principalmente con clientes recurrentes o con leads nuevos?
- ¿Quién es dueño de la cuenta y quién puede reasignarla o fusionarla?
- ¿Una persona puede representar varias empresas? ¿Qué identifica una sucursal?
- ¿Qué datos son obligatorios para calificar y para crear un pedido?
- ¿Qué acceso tienen vendedores, administración, atención y clientes del portal?
- ¿Qué normativa y política interna regulan consentimiento, no-contactar, retención y borrado?
- ¿Qué cadencias, métricas, monedas y zonas horarias son reales para el forecast?
- ¿Qué versión/edición de ERPNext, Dynamics, Oracle o SAP se evaluará, si alguna?

## Referencias oficiales consultadas

1. [ERPNext — Introduction to CRM](https://docs.frappe.io/erpnext/CRM), [Lead](https://docs.frappe.io/erpnext/lead), [Opportunity](https://docs.frappe.io/erpnext/opportunity), [Contact](https://docs.frappe.io/erpnext/contact), [CRM Settings](https://docs.frappe.io/erpnext/crm_settings).
2. [Microsoft Learn — Qualify and convert a lead](https://learn.microsoft.com/en-us/dynamics365/sales/qualify-lead-convert-opportunity-sales), [Opportunity stages](https://learn.microsoft.com/en-us/dynamics365/sales/move-opportunity-stages), [Activities](https://learn.microsoft.com/en-us/dynamics365/sales/manage-activities), [Timeline](https://learn.microsoft.com/en-us/dynamics365/sales/timeline-activities), [Accounts and contacts](https://learn.microsoft.com/en-us/dynamics365/sales/accounts-contacts), [Relationship analytics](https://learn.microsoft.com/en-us/dynamics365/sales/relationship-analytics-overview).
3. [Oracle — Overview of opportunities](https://docs.oracle.com/en/cloud/saas/sales/oasal/overview-of-opportunities.html), [Overview of activities](https://docs.oracle.com/en/cloud/saas/sales/oasal/overview-of-activities.html), [Sales Automation implementation guide](https://docs.oracle.com/cd/G24923_01/trans/F77845-23/implementing-sales.pdf).
4. [SAP Help — Create opportunities](https://help.sap.com/docs/sap-cloud-for-customer/intelligent-sales-add-on-for-sap-sales-cloud-b4bb2e0a5bec4458a22bb0da507eb906/create-opportunities), [Add contacts and sales team members](https://help.sap.com/docs/CX_NG_SALES/ea5ff8b9460a43cb8765a3c07d3421fe/995f549f453148588e8ab561e4fea875.html), [Create accounts and sales/activity history](https://help.sap.com/docs/CX_CNS_ESM/f1437ed0c63b464983503b1a1dc6af8a/7fffce52cb6f490f8f9e6ee6fc0b6a7d.html).
5. [APQC — PCF FAQ](https://www.apqc.org/process-frameworks/pcf-faqs) y [PCF one-pager](https://www.apqc.org/sites/default/files/files/PCF%20One-Pager%20March%202016.pdf).

**Nota de evidencia:** las capacidades de proveedor están citadas; las recomendaciones HOLAMIGO, límites DDD, eventos, roles consolidados, métricas propuestas y reglas de identidad están marcadas **[A]**. Lo que requiere entrevista, política o prueba sobre una versión concreta está marcado **[P] Pendiente de verificación**.
