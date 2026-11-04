# HOLAMIGO CORE · Fase 2 · 05 — Implicaciones arquitectónicas

**Corte:** 2026-11-03.  
**Alcance:** evaluación conceptual de DDD, arquitectura hexagonal, monolito modular, Laravel, contratos API, operación offline y sincronización para ERP/WMS/OMS/CRM.  
**Naturaleza:** análisis arquitectónico y límites de decisión. **No selecciona una arquitectura definitiva, no prescribe Laravel como obligación, no define tablas/endpoints/UI y no implementa código.**

## 0. Cómo leer este documento

La Fase 1 ya investigó los dominios. Los documentos `01-ERP.md`–`06-SOURCES.md` y los patrones `01-STANDARDS.md`–`04-REUSE-MATRIX.md` se leyeron antes de redactar este documento. Aquí no se repiten los procesos; se traducen sus consecuencias en hipótesis arquitectónicas verificables.

### 0.1 Clasificación HOLAMIGO

| Clase | Significado | Ejemplo en este documento |
|---|---|---|
| **A — Infraestructura universal** | Capacidad técnica transversal que no debe decidir el significado de negocio. | Identidad técnica, correlación, reloj, idempotencia, seguridad y observabilidad. |
| **B — Capacidad empresarial reutilizable** | Capacidad funcional que puede servir a varios contextos, recibiendo la política local del consumidor. | Excepciones, aprobaciones, lineage, read models y tareas. |
| **C — Regla específica de dominio** | Invariante cuya autoridad pertenece a CRM, OMS, WMS o ERP. | Reserva ≠ stock; picking ≠ despacho; factura ≠ pago. |
| **D — Configuración de empresa** | Política o parámetro dependiente de empresa, sede, canal, producto, rol, umbral o jurisdicción. | Tolerancias, estados, permisos, offline permitido y resolución de conflictos. |
| **E — Integración externa** | Contrato, identidad o hecho cuyo dueño está fuera del contexto local. | DIAN, banco, transportista, GS1, proveedor de pagos o canal comercial. |

### 0.2 Naturaleza de la evidencia

| Etiqueta | Qué significa | Qué no significa |
|---|---|---|
| **[ESTÁNDAR OFICIAL]** | Norma, RFC o especificación publicada por el organismo/proyecto titular. | No implica que HOLAMIGO deba certificarse, adoptar todo el estándar o satisfacer una obligación legal. |
| **[PROVEEDOR]** | Capacidad documentada por Laravel, Microsoft, Oracle, ERPNext, SAP u otro proveedor. | No es una regla universal ni demuestra portabilidad entre ediciones. |
| **[PATRÓN ARQUITECTÓNICO]** | Recomendación de diseño derivada del análisis de HOLAMIGO o de una fuente autoral de arquitectura. | No es una funcionalidad existente ni una decisión definitiva. |
| **[PENDIENTE]** | Requiere entrevista, política, revisión legal/contable, versión contratada, prueba o evidencia de operación real. | No debe convertirse en requisito implementable por inferencia. |

> **Regla de honestidad:** una característica de Laravel o de un ERP comercial puede demostrar que una técnica es posible en ese producto. No convierte esa técnica en estándar de dominio ni en la arquitectura correcta para HOLAMIGO.

## 1. Conclusión ejecutiva sin selección definitiva

El modelo de Fase 1 es **compatible** con DDD, puertos y adaptadores y un monolito modular. Esa compatibilidad no prueba que alguna de esas opciones sea la arquitectura final.

La consecuencia más fuerte no es tecnológica: HOLAMIGO tiene varias autoridades de hecho. CRM gobierna relación e intención comercial; OMS gobierna pedido y compromiso; WMS gobierna hechos físicos; ERP gobierna obligación, pago, caja y conciliación según su alcance. Una arquitectura que comparta un único `Customer`, `Movement`, `Order.status` o ledger transversal ocultaría esas diferencias.

La hipótesis arquitectónica que mejor conserva los patrones ya documentados es:

1. **Límites lógicos primero:** bounded contexts, ownership, invariantes y contratos antes de decidir procesos separados.
2. **Transacciones locales:** cada contexto confirma sus hechos dentro de su propia unidad de consistencia.
3. **Mensajes y referencias entre contextos:** la consistencia entre CRM/OMS/WMS/ERP es normalmente eventual y observable, no una transacción distribuida fingida.
4. **Adaptadores externos aislados:** Laravel, DIAN, bancos, transportistas, GS1 y proveedores de pagos no deben filtrarse como semántica interna.
5. **Offline sólo donde el caso lo justifique:** la operación desconectada introduce estados pendientes, reintentos, duplicados y conflictos; no es un interruptor universal.

Esto es una **hipótesis de trabajo [PATRÓN ARQUITECTÓNICO]**, no una selección de arquitectura. Falta evidencia de volumen, equipo, dispositivos, conectividad, jurisdicción, SLA, presupuesto operativo y contratos externos.

## 2. Hechos y restricciones que la arquitectura debe preservar

### 2.1 Autoridad por contexto

| Contexto candidato | Autoridad principal | Puede publicar | No debe inventar |
|---|---|---|---|
| **Relaciones comerciales / CRM** | Persona, organización/cuenta, relación, oportunidad, actividad e historial comercial. | Aceptación comercial, oportunidad ganada, actividad y próxima acción. | Pedido firme, stock, factura, crédito o pago. |
| **Pedidos comerciales / OMS** | Pedido, línea, snapshot, hold, cambio, promesa, remanente y devolución comercial. | Demanda liberada, cambio aceptado, excepción y estado compuesto de lectura. | Confirmación de picking, despacho, entrega externa, factura o pago. |
| **Inventario físico / WMS** | Saldo operativo, ubicación, lote/serie, tarea, recepción, picking, packing, conteo y ajuste físico. | Hechos físicos confirmados y diferencias. | Precio, promesa comercial, factura, costo contable, crédito o aceptación del cliente. |
| **Finanzas operativas / ERP** | Sesión de caja, factura/obligación, pago, aplicación, extracto, conciliación y asiento según alcance. | Estado financiero autorizado, pago registrado y conciliación. | Recepción física, entrega, intención comercial o contacto CRM. |
| **Integración y evidencia** | Mensaje, correlación, entrega técnica, reintento, rechazo y trazabilidad del intercambio. | Aceptación/rechazo técnico y estado de integración. | Validar por sí misma que el hecho de negocio sea correcto. |

La tabla es un límite de responsabilidad, no una propuesta de cinco aplicaciones o cinco bases de datos. Un bounded context y una microapp pueden coincidir, pero no son sinónimos.

### 2.2 Invariantes que atraviesan las opciones

Estas reglas son **C — [PATRÓN ARQUITECTÓNICO] aplicado al dominio**, apoyadas por la investigación de Fase 1; no son texto literal de ISO, Laravel ni de un proveedor:

- Orden/pedido, recepción, picking, despacho, factura, pago y conciliación son hechos distintos.
- Reserva, asignación, autorización y tarea son intenciones o controles; no cambian por sí solas stock, saldo o entrega confirmados.
- Una vista `completado` puede servir para consulta, pero no sustituye los ciclos de línea, tarea, factura, pago, devolución e integración.
- Un hecho confirmado se corrige mediante reversa, ajuste, enmienda o nueva versión según el contexto; no mediante edición silenciosa.
- Un mensaje repetido no duplica un pedido, movimiento, pago, recepción, tarea o auditoría de negocio.
- Una aprobación genérica no reemplaza la regla de dominio que decide si una excepción es válida.

## 3. DDD: implicaciones y límites

### 3.1 Qué aporta DDD aquí

DDD es una disciplina de modelado y lenguaje, no un estándar técnico. La guía de Microsoft identifica los bounded contexts como un patrón central de DDD y describe cada contexto como un límite conceptual que puede evolucionar de forma independiente ([Microsoft, Architectural principles](https://learn.microsoft.com/en-us/dotnet/architecture/modern-web-apps-azure/architectural-principles)). La documentación de Microsoft sobre análisis de dominio advierte que los límites deben emerger del negocio y no de una partición mecánica de funcionalidades ([Azure, domain analysis](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/domain-analysis)).

Para HOLAMIGO, DDD aporta:

1. **Lenguaje ubicuo controlado:** “cliente”, “reserva”, “entrega”, “cierre” y “movimiento” necesitan calificativo de contexto.
2. **Bounded contexts explícitos:** CRM, OMS, WMS y ERP pueden compartir referencias sin compartir invariantes.
3. **Agregados pequeños y responsables:** el agregado protege una consistencia local; no debe abarcar pedido + stock + factura + pago.
4. **Eventos como hechos del dueño:** `DispatchConfirmed` sólo lo publica WMS si WMS confirmó despacho; OMS puede consumirlo y actualizar su seguimiento.
5. **Anti-corruption layers:** una traducción entre ERPNext, Dynamics, SAP, Oracle, DIAN o banco evita que sus nombres contaminen el modelo interno.

### 3.2 Mapa conceptual de contextos

| Contexto | Agregados/ciclos que merece explorar | Referencias externas | Riesgo de fusión |
|---|---|---|---|
| CRM | Cuenta/relación, oportunidad, actividad, consentimiento [P] | Pedido, factura, identidad fiscal | Convertir una oportunidad ganada en venta o mezclar PII con saldo. |
| OMS | Pedido, línea, hold, cambio, demanda, devolución comercial | Producto, disponibilidad, hechos WMS, saldo ERP | Derivar `entregado` desde picking o facturar desde una vista. |
| WMS | Saldo por ubicación, recepción, tarea, bulto, conteo, ajuste | Demanda OMS, producto/UOM, transporte | Permitir que una reserva altere stock o que una tarea sea despacho. |
| ERP | Sesión/caja, factura, obligación, pago, aplicación, conciliación | Recepción/dispatch WMS, pedido OMS, banco/DIAN | Usar entrega como pago o construir un ledger financiero desde cualquier microapp. |
| Integración/evidencia | Mensaje, entrega técnica, correlación, retry, DLQ, audit record | Todos los productores/consumidores externos | Convertirse en sistema maestro o aprobar hechos por recibir un mensaje. |

Este mapa es una hipótesis de modelado. La partición final depende de escenarios, equipo y ownership real. La guía de arquitectura de Microsoft **[PROVEEDOR]** señala que un bounded context puede correlacionarse con un microservicio en cierto estilo arquitectónico, pero no que deba desplegarse así ([Microsoft, microservices architecture](https://learn.microsoft.com/en-us/azure/architecture/microservices/)).

### 3.3 Agregados y consistencia

DDD no da permiso para elegir agregados por tablas. Cada agregado debería responder:

- ¿Qué invariantes debe proteger sin consultar remotamente otro contexto?
- ¿Qué comando puede modificarlo y quién tiene autoridad?
- ¿Qué parcialidades, reversas, duplicados y conflictos debe soportar?
- ¿Qué snapshot histórico necesita para explicar la decisión?
- ¿Qué hecho confirmado publica después de su commit?

**Ejemplo de frontera:** `Pedido` puede proteger que una línea no se modifique libremente después de liberar cumplimiento. No debe proteger simultáneamente el saldo físico de WMS ni la aplicación de un pago de ERP. Esos contextos reciben referencias y hechos, y resuelven sus propias transiciones.

### 3.4 Escenarios que validan DDD

1. **Pedido parcial:** OMS conserva 15 solicitadas, 10 despachadas y cinco remanentes; WMS conserva el short pick; ERP conserva factura parcial. Ningún contexto puede “completar” a los demás.
2. **Cambio tardío:** el cliente cambia dirección después de iniciar picking. OMS decide si el cambio es admisible; WMS y transporte resuelven sus trabajos; no se sobrescribe el pedido original.
3. **Contacto actualizado:** CRM cambia teléfono/cargo después de facturar. CRM actualiza su historial; ERP no reescribe el documento fiscal.
4. **Recepción discrepante:** WMS recibe 8 de 10 y pone una en cuarentena; ERP conserva factura por 10 y crea discrepancia. La coincidencia numérica no aprueba el pago.

## 4. Arquitectura hexagonal / puertos y adaptadores

### 4.1 Qué significa y qué no significa

La fuente autoral de Alistair Cockburn define Hexagonal Architecture, también llamada Ports and Adapters, con el objetivo de que una aplicación pueda ser conducida por usuarios, programas, pruebas o lotes y desarrollarse sin depender de la UI, base de datos o dispositivo final ([Cockburn, artículo original de 2005](https://alistair.cockburn.us/hexagonal-architecture/)). Es un **[PATRÓN ARQUITECTÓNICO]**, no una norma oficial.

En HOLAMIGO, la lectura útil es:

| Zona conceptual | Responsabilidad | Ejemplos HOLAMIGO |
|---|---|---|
| **Dominio** | Invariantes, entidades, valores, políticas y eventos internos sin framework. | Reglas de línea OMS, saldo WMS, aplicación ERP, actividad CRM. |
| **Aplicación** | Casos de uso, transacción local, autorización de operación, coordinación con puertos. | Registrar recepción, liberar demanda, aplicar pago, cerrar actividad. |
| **Puertos de entrada** | Operaciones que pueden ser conducidas por HTTP, CLI, batch, dispositivo u otro mensaje. | Confirmar picking, solicitar devolución, importar extracto, registrar actividad offline. |
| **Puertos de salida** | Dependencias que el caso de uso necesita sin conocer la tecnología. | Repositorio, reloj, identidad, bus, banco, DIAN, transportista, almacenamiento de evidencia. |
| **Adaptadores** | Traducción de protocolo/SDK/infraestructura al puerto. | Laravel HTTP, Eloquent, queue, webhook DIAN, app móvil, ERP externo. |

La arquitectura hexagonal **no** define los bounded contexts, no resuelve ownership de datos, no garantiza consistencia distribuida y no convierte un evento en hecho. Puede aplicarse dentro de un módulo de monolito o dentro de un servicio; la topología de despliegue es otra decisión.

### 4.2 Compatibilidad con los patrones existentes

| Patrón previo | Consecuencia hexagonal | Clasificación |
|---|---|---|
| Un hecho, una autoridad | El puerto de salida no puede escribir directamente en otro agregado; publica un contrato o solicita una operación del dueño. | A/C — [PATRÓN ARQUITECTÓNICO] |
| Gateway idempotente | El adaptador conserva `source`, clave externa, correlación, versión y resultado; el dominio decide si acepta. | A/E — [PATRÓN ARQUITECTÓNICO] |
| Corrección compensatoria | El adaptador no “edita” el proveedor; invoca el caso de uso local de reversa/enmienda. | B/C/E — [PATRÓN ARQUITECTÓNICO] |
| Read model | Las consultas pueden tener adaptadores especializados, sin autorizar escrituras sobre el agregado fuente. | B — [PATRÓN ARQUITECTÓNICO] |
| Offline | El dispositivo es un adaptador que registra intención local; la autoridad remota confirma, rechaza o deriva a conflicto. | A/E/C — [PATRÓN ARQUITECTÓNICO] |

### 4.3 Riesgos de una “hexagonal” superficial

- Renombrar `Controllers`, `Services` y `Repositories` sin mover la autoridad ni las invariantes.
- Crear un `GenericRepository` o `GenericService` que abstraiga CRM, OMS, WMS y ERP hasta borrar el lenguaje local.
- Poner reglas en adaptadores HTTP, listeners o modelos ORM para que no existan en el caso de uso.
- Llamar “puerto” a una clase que conoce Eloquent, Laravel Facades y el proveedor externo al mismo tiempo.
- Publicar eventos desde el controlador antes de confirmar la transacción local.
- Usar un bus como sustituto de una decisión de dominio.

La prueba no es la cantidad de carpetas. La prueba es si el dominio puede ejecutarse contra un adaptador de persistencia o entrada alternativo y si sus invariantes pueden probarse sin levantar toda la infraestructura. Esto es **criterio de evaluación [PATRÓN ARQUITECTÓNICO]**, no un requisito oficial.

## 5. Monolito modular frente a servicios distribuidos

### 5.1 Qué significa “monolito modular” en este análisis

Un monolito modular sería una única unidad de despliegue con módulos de dominio separados por lenguaje, dependencias, casos de uso, ownership y contratos internos. No es un CRUD único con carpetas por menú, ni exige una base de datos por módulo.

La opción es compatible con la observación de Martin Fowler de que un enfoque monolith-first puede permitir descubrir límites antes de pagar el costo de microservicios, siempre que exista disciplina de modularidad y no se cree un monolito accidentalmente acoplado ([Martin Fowler, Monolith First](https://martinfowler.com/bliki/MonolithFirst.html)). La fuente es una posición autoral de arquitectura, no un estándar oficial.

### 5.2 Beneficios potenciales para HOLAMIGO

| Beneficio | Por qué importa aquí | Condición |
|---|---|---|
| Transacciones locales simples | Caja, recepción, conteo y pedido pueden confirmarse sin una transacción distribuida. | No compartir entidades mutables entre módulos. |
| Menor costo operativo inicial | Un solo runtime, despliegue, monitoreo y ciclo de soporte. | Observabilidad por módulo y colas separadas cuando haga falta. |
| Evolución de límites | Permite probar el lenguaje antes de extraer servicios. | Contratos internos reales; no invocar tablas de otro módulo. |
| Offline centralizado | Un gateway y una política común de mensajes pueden coordinar dispositivos. | Las reglas de conflicto permanecen en el contexto dueño. |
| Refactorización gradual | Un módulo con presión de escala o integración puede extraerse después. | No depender de transacciones ni joins cross-module. |

### 5.3 Costos y riesgos

| Riesgo | Señal temprana | Control de diseño |
|---|---|---|
| Base de datos compartida sin ownership | Cualquier módulo actualiza cualquier tabla. | Esquema/namespace lógico por contexto, acceso por repositorio/puerto y revisiones de dependencia. |
| Transacción global encubierta | Un caso de uso necesita confirmar CRM + OMS + WMS + ERP a la vez. | Aceptar consistencia eventual y modelar estados pendientes/compensación. |
| Eventos internos como acoplamiento | Un listener conoce modelos y columnas de otro módulo. | Contratos de hechos versionados y adaptadores. |
| Módulos sólo cosméticos | Hay carpetas, pero las reglas siguen en controladores y modelos globales. | Pruebas de arquitectura y dependencias permitidas. |
| Extracción prematura | Cada bounded context tiene infraestructura propia sin necesidad operacional. | Medir volumen, autonomía, equipos, riesgo, SLA e integración antes de separar despliegues. |

### 5.4 Alternativas que deben compararse

| Opción | Ventaja principal | Costo/riesgo principal | Qué debe probarse |
|---|---|---|---|
| **Monolito modular** | Menor complejidad operativa y consistencia local. | Disciplina interna; riesgo de base compartida y acoplamiento invisible. | Aislamiento de módulos, colas, recuperación, concurrencia y contratos. |
| **Servicios separados desde el inicio** | Autonomía de despliegue y aislamiento técnico. | Consistencia eventual, observabilidad, contratos, CI/CD y soporte más costosos. | Operación 24/7, tracing, reintentos, ownership, seguridad y capacidad del equipo. |
| **Aplicación Laravel convencional por capas** | Velocidad inicial y baja fricción de framework. | Puede mezclar dominios en modelos/servicios globales y hacer costosa la separación posterior. | Si las capas conservan lenguaje, ownership y pruebas locales o sólo ocultan un CRUD. |

No se selecciona una de estas opciones. La matriz define evidencia necesaria para la decisión posterior.

## 6. Laravel: compatibilidad, límites y riesgos

### 6.1 Versión verificada

La documentación oficial de Laravel registra **Laravel 13.x**, publicado el 17-03-2026, con requisito mínimo de **PHP 8.3** y soporte de correcciones de seguridad hasta el 17-03-2028 ([Laravel 13.x Release Notes](https://laravel.com/docs/13.x/releases)). Esto describe la versión del framework, no la versión que HOLAMIGO tenga instalada: la versión real del repositorio y la de producción siguen **[PENDIENTE]** de inspección del `composer.lock`, runtime y despliegue.

No se debe actualizar ni asumir Laravel 13 sólo por ser la versión vigente al corte. Una decisión de framework debe incluir compatibilidad de PHP, extensiones, paquetes, base de datos, workers, hosting y estrategia de upgrade.

### 6.2 Dónde Laravel encaja bien

Laravel puede ser un **adaptador y runtime** para un monolito modular o para un módulo hexagonal:

| Capacidad oficial Laravel 13.x | Implicación arquitectónica | Clasificación |
|---|---|---|
| Service container y contratos | Permite inyectar puertos y sustituir adaptadores; la documentación muestra bindings de interfaces a implementaciones ([Service Container](https://laravel.com/docs/13.x/container), [Contracts](https://laravel.com/docs/13.x/contracts)). | A — [PROVEEDOR] |
| Transacciones de base de datos | Da una herramienta para consistencia local; no coordina una transacción de varios contextos o proveedores ([Database](https://laravel.com/docs/13.x/database)). | A/C — [PROVEEDOR] |
| Eventos después de commit | Permite evitar publicar un evento antes de confirmar una transacción local ([Events](https://laravel.com/docs/13.x/events)). | A — [PROVEEDOR] |
| Queues y workers | Permite trabajos asíncronos sobre base de datos, Redis, SQS y otros drivers; no resuelve idempotencia ni conflictos de negocio ([Queues](https://laravel.com/docs/13.x/queues)). | A/E — [PROVEEDOR] |
| HTTP Client | Facilita adapters hacia APIs externas, retries y concurrencia; no define el contrato semántico del dominio ([HTTP Client](https://laravel.com/docs/13.x/http-client)). | E — [PROVEEDOR] |
| Cache locks / unique jobs | Puede ayudar a coordinar concurrencia técnica, pero no reemplaza la revalidación de saldo, versión y autorización. | A/C — [PROVEEDOR] |

### 6.3 Lo que Laravel no resuelve

- No define bounded contexts, agregados, lenguaje ubicuo ni ownership de datos.
- No impide que Eloquent convierta tablas compartidas en el modelo de facto.
- No garantiza que un evento de framework sea un hecho de negocio confirmado.
- No ofrece por sí solo una estrategia de outbox, inbox, sincronización offline, resolución de conflictos o versionado semántico de contratos.
- No convierte una cola, un webhook exitoso o un `200 OK` en pago, entrega, recepción o aceptación comercial.
- No prueba cumplimiento de ISO, IFRS, DIAN, GS1, privacidad o auditoría.

### 6.4 Guardas para usar Laravel sin degradar DDD

1. El dominio no debe depender de clases concretas de Laravel para expresar invariantes.
2. Los casos de uso deben invocar puertos; los controladores y jobs sólo traducen entrada y salida.
3. Eloquent no debe ser la autoridad compartida entre módulos; cada contexto decide qué persistencia necesita.
4. Los eventos de integración deben ser contratos versionados y serializables, no objetos ORM vivos.
5. `after_commit` es una condición mínima para eventos derivados de una transacción; no reemplaza outbox ni reintentos auditables.
6. Las colas deben tener claves de idempotencia, política de retries, DLQ/replay controlado, métricas y resolución de fallos.
7. Las Facades son una comodidad de framework; en puertos y dominio deben preferirse dependencias explícitas cuando el acoplamiento afecte la prueba o la evolución.

Estas guardas son **[PATRÓN ARQUITECTÓNICO]**, no una convención oficial de Laravel.

## 7. Contratos API y eventos

### 7.1 Versiones y naturaleza de las referencias

Al corte, el sitio oficial de OpenAPI lista **3.2.1** y **3.2.0** entre las versiones de la especificación **[ESTÁNDAR OFICIAL]** ([OpenAPI Specification](https://spec.openapis.org/oas/)). RFC 9110 **[ESTÁNDAR OFICIAL IETF]** define la semántica HTTP y su modelo stateless de request/response ([IETF RFC 9110](https://www.rfc-editor.org/rfc/rfc9110.html)). RFC 9457 **[ESTÁNDAR OFICIAL IETF]**, publicado en julio de 2023, define Problem Details para APIs HTTP y obsoleta RFC 7807 ([IETF RFC 9457](https://www.rfc-editor.org/rfc/rfc9457.html)).

CloudEvents registra **v1.0.2** como release estable actual en su repositorio oficial; la rama principal puede contener trabajo posterior, por lo que no debe citarse un WIP como versión contractual ([CloudEvents Specification](https://github.com/cloudevents/spec), [releases](https://github.com/cloudevents/spec/releases)). CloudEvents es una especificación del proyecto hospedado por CNCF, no una norma ISO/IETF.

### 7.2 Implicación: contrato no es autoridad

OpenAPI describe la interfaz HTTP; no define si `POST /orders` crea un pedido firme, una solicitud pendiente o un duplicado rechazado. CloudEvents describe metadatos y forma de eventos; no decide si `DispatchConfirmed` es verdadero. La autoridad sigue en OMS/WMS/ERP.

Un contrato de HOLAMIGO debería separar, conceptualmente:

| Tipo | Expresa | Debe incluir | No debe prometer |
|---|---|---|---|
| **Comando** | Intención de pedir una operación. | Actor, contexto, clave de idempotencia, versión esperada, datos mínimos y motivo. | Que el hecho ya ocurrió. |
| **Respuesta de comando** | Aceptación, rechazo o procesamiento pendiente. | Resultado, correlación, estado local, errores estructurados y referencia. | Confirmación de un contexto externo no verificado. |
| **Hecho de dominio** | Algo confirmado por el contexto dueño. | Tipo/version, ID del hecho, sujeto, ocurrido/enviado, contexto, referencia y evidencia. | Que todos los consumidores ya lo aplicaron. |
| **Evento de integración** | Hecho transportado a otro sistema. | Productor, versión, external ID, correlación, entrega, reintento y estado de consumidor. | Transacción distribuida o orden total global. |
| **Proyección/read model** | Vista derivada para consulta. | Fuente, latencia, momento de actualización, estado de frescura y límites. | Permiso para corregir la fuente. |

### 7.3 Reglas mínimas de contrato

**A/E — [PATRÓN ARQUITECTÓNICO] con referencias [ESTÁNDAR OFICIAL]:**

1. Identidad técnica interna estable y `externalId` con fuente/alcance explícitos.
2. `correlationId`, `causationId` o equivalentes para reconstruir la cadena, sin exponer secretos.
3. Clave de idempotencia para comandos repetibles y regla de retención/deduplicación **[PENDIENTE]**.
4. Versión explícita de esquema y compatibilidad hacia atrás; no usar la versión del proveedor como versión del dominio.
5. Timestamps diferenciados: ocurrido en origen, recibido, aceptado, procesado y confirmado; zona horaria explícita.
6. Cantidades/UOM, moneda/precisión y estado de disponibilidad no implícitos.
7. Errores machine-readable con Problem Details cuando el canal sea HTTP; `type`, `title`, `status`, `detail`, `instance` y extensiones controladas según RFC 9457.
8. Separación entre rechazo de transporte, rechazo de contrato, rechazo de autorización, conflicto de dominio y pendiente de revisión.
9. Payloads de integración sin modelos ORM, credenciales, tokens, PII innecesaria ni datos que el consumidor no necesita.
10. Contrato de reintento: qué es seguro reintentar, qué respuesta se conserva y cómo se deriva a DLQ/excepción.

### 7.4 REST, eventos y polling: trade-offs

| Forma | Fortalezas | Costos/riesgos | Encaje posible |
|---|---|---|---|
| HTTP/REST con OpenAPI | Descubrible, interoperable, sencillo para comandos y consultas. | No ofrece por sí solo entrega garantizada, orden, deduplicación ni consistencia. | Portales, backoffice, adapters y comandos de contexto. |
| Webhooks/eventos | Desacopla productores y consumidores y evita polling constante. | Reintentos, firma, replay, orden parcial, duplicados y evolución de esquema. | Hechos WMS/OMS/ERP y notificaciones externas, con gateway. |
| Polling incremental | Simple de operar en partners limitados y útil para recuperar estados. | Latencia, carga, cursores, duplicados y cambios mientras se pagina. | Bancos, transportistas o terceros sin webhook confiable. |
| Mensajería/broker | Buffer, reintento, fan-out y desacoplamiento. | Operación adicional, DLQ, observabilidad y semántica de entrega. | Sólo si volumen, autonomía o integración lo justifican. |

No se debe elegir transporte por moda. Primero se define el hecho, su autoridad, tolerancia a duplicados, latencia, orden, replay y seguridad; luego se elige el mecanismo.

## 8. Operación offline y sincronización

### 8.1 Qué problema agrega offline

Offline no significa “usar la misma aplicación sin red”. Significa que el dispositivo puede aceptar una intención o registrar una observación cuando el servidor no puede validar todo todavía. Aparecen dos tiempos y, potencialmente, dos versiones:

- tiempo de captura/ejecución local;
- tiempo de recepción/validación/confirmación del servidor.

Por eso, `guardado en el dispositivo`, `enviado`, `recibido`, `aceptado`, `aplicado`, `rechazado` y `requiere revisión` deben ser estados distinguibles. Una UI que muestra “completado” mientras sólo guardó localmente sería una afirmación falsa.

### 8.2 Dónde tiene sentido y dónde es riesgoso

| Caso | Offline potencial | Riesgo de aceptar localmente | Tratamiento conceptual |
|---|---|---|---|
| Picking/packing móvil | Alto si el dispositivo escanea y conserva tareas asignadas. | Doble picking, stock ya cambiado, lote/serie incorrecto. | Cola local de comandos, evidencia de dispositivo, revalidación y conflicto WMS. |
| Conteo cíclico | Medio/alto. | Dos conteos incompatibles o saldo cambiado durante el conteo. | Capturar observación; aprobar/ajustar sólo bajo política WMS. |
| Recepción | Medio. | Aceptar cantidad/daño sin expectativa, lote o autorización. | Registrar recepción local pendiente; servidor valida y puede poner en cuarentena. |
| Pedido comercial | Medio. | Precio, cliente, crédito, duplicado o disponibilidad desactualizados. | Capturar solicitud; OMS decide aceptación/promesa al sincronizar. |
| Caja/egreso | Bajo/alto riesgo. | Duplicar efectivo, aprobar gasto sin autoridad o cerrar un turno dos veces. | Política explícita por sede/medio; cierre sensible requiere revalidación y revisión. |
| CRM/actividad | Alto para notas y visitas. | Contactar sin consentimiento actualizado o duplicar actividad. | Capturar actividad con autoría/tiempo; sincronizar restricciones y deduplicar. |
| Pago/fiscalidad | Muy restringido. | El comprobante local puede no probar autorización, liquidación o validación DIAN. | Registrar intento o evidencia pendiente; confirmación sólo por proveedor/ERP externo. |

La capacidad offline es **B/E**, pero las condiciones de aceptación son **C/D/E**. No existe una política universal de “offline permitido”.

### 8.3 Flujo de sincronización conceptual

1. El dispositivo crea una intención con `deviceId`, clave idempotente, actor, tiempo local, versión observada, evidencia y correlación.
2. La intención queda en una cola local durable y visible; no se declara confirmada por estar almacenada.
3. El gateway reenvía cuando hay conectividad, conserva respuesta y aplica deduplicación por fuente/alcance.
4. El contexto dueño revalida autorización, versión, disponibilidad, estado y reglas de negocio.
5. El resultado es `accepted`, `rejected`, `duplicate`, `pending` o `needs-review`, con motivo y referencia al hecho confirmado si existe.
6. El dispositivo reconcilia su vista local sin sobrescribir silenciosamente la decisión del servidor.
7. Los conflictos se resuelven con una política local: rechazo, nueva versión, compensación, revisión humana o prioridad declarada.

### 8.4 Qué no se debe hacer

- Resolver todo conflicto con “last write wins”; puede perder un conteo, un cambio de precio o una autorización.
- Usar la hora del dispositivo como autoridad única.
- Reintentar un comando no idempotente sólo porque no llegó la respuesta HTTP.
- Crear una nueva recepción/pago cada vez que el dispositivo vuelve a conectarse.
- Tratar una foto, firma dibujada o comprobante local como confirmación fiscal/bancaria sin validar el contrato externo.
- Sincronizar tablas completas como si fueran hechos; sincronizar comandos, observaciones y hechos con ownership.

### 8.5 Operación offline y Laravel

Laravel puede alojar el API, el gateway, la cola y los procesos de reconciliación. Sus queues unifican drivers de ejecución asíncrona y sus eventos pueden esperar al commit local, pero la documentación oficial no convierte esas capacidades en sincronización offline ni resolución de conflictos ([Laravel queues](https://laravel.com/docs/13.x/queues), [Laravel events](https://laravel.com/docs/13.x/events)). El almacenamiento local del dispositivo, la política de conflictos, la autoridad WMS/OMS/ERP y la seguridad del dispositivo siguen fuera del framework.

## 9. Implicaciones de datos, transacciones y consistencia

### 9.1 Consistencia local frente a consistencia entre contextos

| Nivel | Qué debe garantizar | Qué no debe fingir |
|---|---|---|
| Agregado/contexto | Invariantes locales, autorización, versión, auditoría y commit atómico cuando corresponda. | Que un commit local confirmó otro contexto. |
| Mensaje/gateway | Correlación, deduplicación, reintento, estado de entrega y evidencia de rechazo. | Que entregar el mensaje aplicó el negocio. |
| Read model | Proyección reconstruible, fuente, latencia y frescura. | Que la vista es el sistema de registro. |
| Offline | Durabilidad local, estados pendientes, replay seguro y resolución de conflictos. | Que una captura local es verdad global. |

**Consecuencia:** un pedido liberado puede quedar `pendiente de aceptación WMS`; una recepción puede quedar `pendiente de disponibilidad`; una factura puede quedar `en hold`; un pago puede quedar `no asignado` o `pendiente de confirmación`. Estos estados no son fallas del diseño: son evidencia honesta de consistencia eventual.

### 9.2 Una base de datos no equivale a una transacción de dominio

Un monolito puede compartir un motor de base de datos y aun así necesitar límites lógicos estrictos. La transacción técnica debe tener el alcance de la invariante que protege. Una transacción que escribe pedido, stock y pago simultáneamente puede parecer conveniente, pero crea una autoridad falsa y vuelve imposible tratar fallas parciales de WMS, banco o fiscalidad.

La alternativa conceptual es:

- commit local del hecho dueño;
- publicación de un contrato de integración después del commit;
- consumo idempotente;
- estado visible de integración;
- compensación o revisión cuando el consumidor no puede aplicar el hecho.

Es una **[PATRÓN ARQUITECTÓNICO]**, no una obligación de usar broker, outbox o microservicios.

## 10. Matriz de trade-offs arquitectónicos

| Criterio | DDD + hexagonal dentro de monolito modular | Servicios separados desde el inicio | Laravel convencional con capas globales |
|---|---|---|---|
| Claridad de dominio | Alta si se respetan contextos y lenguaje. | Puede ser alta, pero el despliegue puede cristalizar límites equivocados. | Variable; alta deuda si los modelos globales mezclan semánticas. |
| Transacciones locales | Simples y rápidas. | Requieren mensajes/compensación entre servicios. | Simples, pero pueden abarcar dominios indebidamente. |
| Costo operativo | Bajo/medio. | Alto desde el primer día. | Bajo inicialmente. |
| Evolución independiente | Lógica alta; despliegue compartido. | Alta por servicio, con costo de contratos y operación. | Baja si hay dependencias ORM y Facades cruzadas. |
| Offline/sync | Puede centralizar gateway y conservar límites. | Natural para dispositivos/edge, pero sube la complejidad de observabilidad. | Tiende a resolverlo con jobs sin modelar conflictos. |
| Aislamiento de fallas | Proceso único; una falla puede afectar más módulos. | Mayor aislamiento, pero más puntos de fallo. | Similar al monolito sin guardas. |
| Capacidad del equipo requerida | DDD, modularidad, testing arquitectónico y operación de colas. | Lo anterior + plataforma distribuida, tracing y despliegues independientes. | Framework y CRUD, pero riesgo de deuda de dominio. |
| Riesgo dominante | Monolito modular de mentira. | Distribución prematura y consistencia eventual accidental. | Mega-modelo y autoridad ambigua. |
| Evidencia necesaria | Dependencias, escenarios y límites internos. | SLA, volumen, autonomía, contratos y operación 24/7. | Pruebas de que las capas no mezclan invariantes. |

La tabla compara opciones; no contiene una decisión de arquitectura definitiva.

## 11. Límites de decisión

### 11.1 Puede definirse ahora como criterio

| Criterio | Clasificación | Estado |
|---|---|---|
| Cada contexto mantiene su autoridad e invariantes. | C | **Adoptable como regla de modelado.** |
| Una microapp no implica un microservicio. | B | **Adoptable como límite conceptual.** |
| Los contratos intercambian referencias/hechos, no agregados ORM mutables. | A/B/E | **Adoptable como patrón.** |
| Los hechos confirmados se corrigen compensatoriamente. | B/C | **Adoptable como principio, forma local pendiente.** |
| OpenAPI/RFC/CloudEvents se usan como formatos/semántica de intercambio, no como autoridad de dominio. | A/E | **Adoptable con versión contractual explícita.** |
| Offline conserva intenciones y estados pendientes; no promete confirmación global. | B/C/E | **Adoptable como regla de seguridad conceptual.** |

### 11.2 No debe decidirse todavía

| Decisión | Por qué no está madura |
|---|---|
| Laravel 13 como versión final | Falta verificar checkout, `composer.lock`, PHP, extensiones, paquetes, hosting y soporte operativo. |
| Monolito modular definitivo | Faltan volumen, concurrencia, equipo, aislamiento de fallas, SLA y presión de despliegue independiente. |
| Microservicios por CRM/OMS/WMS/ERP | Un bounded context no demuestra necesidad de proceso, base o equipo separado. |
| Broker, outbox, saga o workflow engine | Faltan contratos, volumen, fallas reales, reintentos y requerimientos de auditoría. |
| Política de offline | Falta decidir dispositivos, conectividad, operaciones permitidas, tolerancia al conflicto y autoridad durante desconexión. |
| OpenAPI 3.2.1 como versión única | La herramienta/cliente, compatibilidad y política de evolución todavía no están fijadas. |
| CloudEvents como formato obligatorio | Sólo tiene sentido si existe integración de eventos que lo justifique; no reemplaza contrato interno. |
| Base de datos por contexto | La separación física puede ser útil o costosa; necesita evidencia de ownership, seguridad, escala y recuperación. |
| Marco fiscal/contable final | DIAN, documentos, retenciones, firma, conservación y política contable colombiana siguen pendientes de validación profesional. |

## 12. Riesgos arquitectónicos y controles de validación

| Riesgo | Señal | Control/escenario que debe pasar |
|---|---|---|
| Mega-agregado común | CRM puede editar saldo o WMS puede cambiar precio. | Revisión de dependencias y escenario de teléfono CRM posterior a factura. |
| Evento antes del commit | OMS recibe `PickConfirmed` aunque WMS hizo rollback. | Prueba de fallo entre commit local y publicación; reintento sin duplicar. |
| Duplicado offline | Reconexión crea dos recepciones o dos egresos. | Replay de la misma clave desde dos reintentos/dispositivos. |
| Conflicto perdido | `last write wins` borra un conteo o cambio autorizado. | Dos dispositivos modifican la misma línea/ubicación durante desconexión. |
| API que promete demasiado | `200 OK` se interpreta como pago o entrega. | Contrato con estados `accepted/pending/rejected/needs-review`. |
| Laravel como arquitectura | Todo termina en modelos Eloquent y listeners globales. | Pruebas de arquitectura que bloqueen dependencias cross-context. |
| Monolito sin módulos | Cualquier módulo hace joins y updates a tablas ajenas. | Matriz de ownership y acceso; revisión de cambios de esquema. |
| Microservicios prematuros | Más tiempo operando infraestructura que resolviendo dominio. | Umbrales de extracción basados en volumen, autonomía, SLA, equipo y riesgo. |
| Evidencia no reconstruible | No se sabe quién/qué/por qué/versión aplicó una decisión. | Replay de pedido parcial, recepción discrepante, devolución y pago parcial. |
| Versión ambigua | Contrato cita “OpenAPI latest”, “Laravel current” o proveedor sin release. | Fijar versión, URL versionada, fecha de verificación y compatibilidad. |

## 13. Preguntas abiertas para la siguiente fase

### Dominio y ownership

1. ¿Qué entidad legal, sede, caja, almacén y propietario de stock son autoridades independientes?
2. ¿Quién es dueño de producto/UOM, precio, disponibilidad, cliente transaccional y tercero financiero?
3. ¿Qué parte de la devolución es decisión comercial, qué parte es recepción WMS y qué parte es crédito ERP?
4. ¿Qué documento y evidencia hacen que un pedido de WhatsApp sea aceptación comercial firme?

### Consistencia e integración

5. ¿Qué hechos necesitan confirmación síncrona y cuáles pueden quedar pendientes?
6. ¿Qué integraciones reales existen con DIAN, banco, proveedor de pagos, transportista, GS1 o ERP externo?
7. ¿Qué claves externas son estables y qué ventana de deduplicación se puede garantizar?
8. ¿Qué mensajes pueden llegar duplicados, fuera de orden o después de una reversa?

### Offline

9. ¿Qué dispositivos operan sin red y durante cuánto tiempo?
10. ¿Qué operaciones se permiten offline: actividad CRM, picking, conteo, recepción, pedido, caja o egreso?
11. ¿Qué conflicto requiere rechazo, revisión humana, prioridad por versión o compensación?
12. ¿Qué evidencia del dispositivo es confiable, mínima y legalmente admisible para el caso concreto?

### Plataforma y operación

13. ¿Qué versión de PHP/Laravel y qué paquetes existen realmente en el checkout y producción?
14. ¿Cuál es el límite operacional que justificaría separar un módulo: volumen, SLA, equipo, riesgo o proveedor?
15. ¿Qué nivel de observabilidad, respaldo, restauración, retención y auditoría se exige por contexto?
16. ¿Quién opera workers, retries, DLQ, replay y conflictos fuera de horario?

## 14. Referencias primarias y oficiales

### Fase 1 y patrones HOLAMIGO

- [01-ERP.md](../research/01-ERP.md)
- [02-WMS.md](../research/02-WMS.md)
- [03-OMS.md](../research/03-OMS.md)
- [04-CRM.md](../research/04-CRM.md)
- [05-COMPARATIVE-ANALYSIS.md](../research/05-COMPARATIVE-ANALYSIS.md)
- [06-SOURCES.md](../research/06-SOURCES.md)
- [01-STANDARDS.md](01-STANDARDS.md)
- [02-COMMON-PATTERNS.md](02-COMMON-PATTERNS.md)
- [03-DOMAIN-SPECIFIC-RULES.md](03-DOMAIN-SPECIFIC-RULES.md)
- [04-REUSE-MATRIX.md](04-REUSE-MATRIX.md)

### DDD y arquitectura

- [Microsoft — Architectural principles: bounded contexts and DDD](https://learn.microsoft.com/en-us/dotnet/architecture/modern-web-apps-azure/architectural-principles)
- [Microsoft Azure — Use domain analysis to model microservices](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/domain-analysis)
- [Microsoft Azure — Microservices architecture style](https://learn.microsoft.com/en-us/azure/architecture/microservices/)
- [Alistair Cockburn — Hexagonal Architecture, original 2005 article](https://alistair.cockburn.us/hexagonal-architecture/)
- [Martin Fowler — Monolith First](https://martinfowler.com/bliki/MonolithFirst.html)

### Laravel 13.x

- [Laravel 13.x Release Notes](https://laravel.com/docs/13.x/releases)
- [Laravel 13.x Service Container](https://laravel.com/docs/13.x/container)
- [Laravel 13.x Contracts](https://laravel.com/docs/13.x/contracts)
- [Laravel 13.x Database](https://laravel.com/docs/13.x/database)
- [Laravel 13.x Events](https://laravel.com/docs/13.x/events)
- [Laravel 13.x Queues](https://laravel.com/docs/13.x/queues)
- [Laravel 13.x HTTP Client](https://laravel.com/docs/13.x/http-client)

### Contratos y protocolos

- [OpenAPI Specification](https://spec.openapis.org/oas/) — versiones publicadas visibles al corte, incluida 3.2.1.
- [IETF RFC 9110 — HTTP Semantics](https://www.rfc-editor.org/rfc/rfc9110.html)
- [IETF RFC 9457 — Problem Details for HTTP APIs](https://www.rfc-editor.org/rfc/rfc9457.html)
- [CloudEvents Specification](https://github.com/cloudevents/spec)
- [CloudEvents releases](https://github.com/cloudevents/spec/releases) — v1.0.2 como release estable visible al corte; la rama WIP no se trata como contrato.

## 15. Cierre de alcance

Este documento **no** declara que HOLAMIGO deba usar DDD, hexagonal, monolito modular, Laravel 13, OpenAPI 3.2.1, CloudEvents, offline-first o microservicios. Declara qué compatibilidades, trade-offs, riesgos y preguntas deben ser resueltos antes de seleccionar una arquitectura.

La arquitectura definitiva deberá emerger de escenarios reales, ownership explícito, contratos versionados, pruebas de fallos y una decisión consciente sobre qué consistencia vale la complejidad que cuesta.
