# HOLAMIGO CORE · Fase 1 · 01 — ERP

**Foco:** caja, pagos, finanzas operativas, compras y transacciones. **Corte:** 2026-11-03.  
**Convención:** **[D]** documentado por un proveedor; cada ID `E##` remite a una fuente oficial en §Referencias. **[A]** modelo analítico, no norma universal; **[P]** decisión o comprobación pendiente. Corte de navegación: 2026-11-03.

## Síntesis ejecutiva

Un ERP integra compromisos, documentos operativos y consecuencias financieras. Para HOLAMIGO, el descubrimiento fundamental es que **pedido, entrega, factura y pago representan hechos diferentes**: registrar uno no prueba que hayan ocurrido los demás. ERPNext separa pedido de compra, recepción física, factura del proveedor y pago; Dynamics 365 Finance verifica diferencias entre orden, recepción y factura; Oracle valida facturas y puede retenerlas por excepciones [D: E01, E02, E06, E10, E13].

**Implicación [A]:** las microapps de arqueo, egresos, pagos y compras pueden operar con autonomía funcional, pero necesitan compartir referencias de empresa, documento, contraparte y eventos, **sin inventar un libro contable único en todas las microapps**.

## A. Objetivos y problemas que resuelve

| Necesidad empresarial | Respuesta ERP observada | Evidencia |
|---|---|---|
| Saber cuánto se debe y a quién | Facturas de compra y saldos abiertos con pagos aplicados | [D: E01, E03, E04] |
| Saber cuánto se cobró y dónde quedó | Pagos, medios, cuentas caja/banco y conciliaciones | [D: E03, E05, E07, E11] |
| Controlar compras sin pagar por mercancía no recibida | Orden, recepción, factura; matching 2/3 vías | [D: E01, E02, E10] |
| Corregir errores sin perder efectos financieros | Asientos, cancelaciones/ajustes y controles de contabilización | [D: E06, E13, E16] |
| Determinar si un turno de caja cuadra | Apertura, totales por medio, declaración y cierre de sesión | [D: E07, E12, E18] |
| Analizar rentabilidad por sede/área | Cuenta, centro de costo y dimensiones de reporte | [D: E06] |

**No confundir [A]:** una *venta* crea una obligación comercial; una *factura* crea un documento de cobro según el proceso; un *pago* expresa movimiento/registro de fondos; una *conciliación* verifica o asigna transacciones existentes. No son sinónimos.

## B. Tipos de empresas que lo utilizan

**[A, extrapolación del alcance funcional documentado]** Comercio minorista y POS, distribuidores B2B, mayoristas, servicios, manufactura, empresas con una o varias sedes, entidades con varias cuentas bancarias y compras recurrentes. No todas requieren el mismo catálogo contable ni un flujo de tres vías: una compra de servicio sin entrada física puede seguir orden → factura → pago [D: E01].

## C. Usuarios y roles operativos

| Rol de negocio | Trabajo y autoridad típica | Frontera que conviene estudiar |
|---|---|---|
| Cajero | Apertura, cobros, egresos autorizados, declaración de efectivo, entrega de turno | No presumir autoridad para aprobar su propia diferencia |
| Supervisor/administrador de tienda | Autoriza gastos/excepciones y revisa cierres | Segregación de aprobación y ejecución [A] |
| Comprador | Solicitudes, cotizaciones, orden y cambios | No es quien certifica necesariamente la recepción |
| Receptor de mercancía | Verifica cantidad, daño, registro recibido/rechazado | No decide unilateralmente pagar una factura |
| Cuentas por pagar | Verifica factura, asocia documentos, propone pago | Diferenciar obligación de salida de dinero |
| Cuentas por cobrar/tesorería | Aplica cobros, controla bancos y conciliaciones | No confundir extracto con pago comercial |
| Contador/responsable financiero | Asientos, periodos, correcciones y reportes | Efectos contables y cierre de periodos |
| Auditor | Consulta histórico, evidencia y excepciones | Lectura independiente; no cambia operaciones |

**[D]** Los productos permiten múltiples perfiles especializados; la tabla es una síntesis de responsabilidades, no una matriz de permisos universal [E07, E10, E12, E13].

## D. Procesos y subprocesos

### D1. Procure-to-pay: bienes físicos [D: E01, E02, E09, E10]

```mermaid
flowchart LR
    R[Necesidad / solicitud] --> Q[Cotización y selección opcionales]
    Q --> O[Orden de compra]
    O --> REC[Recepción física]
    REC --> F[Factura de proveedor]
    F --> VAL[Validación y aprobación]
    VAL --> PAG[Pago]
    PAG --> CON[Aplicación y conciliación]
    REC --> INC[Daño o faltante]
    INC --> REV[Rechazo / recepción parcial]
```

- **Solicitud:** identificar artículo, motivo, cantidad, fecha, origen y autorización. No mueve inventario ni dinero.
- **Cotización/selección:** consultar alternativas/proveedores; opcional según control requerido.
- **Orden:** compromiso por línea con cantidad, precio, impuestos, condiciones, proveedor y destino.
- **Recepción:** observar cantidad realmente llegada; separar aceptado y rechazado, permitir múltiples recepciones [E02].
- **Factura:** registrar lo cobrado por proveedor; su *posteo* reconoce obligación según configuración [E01, E06].
- **Matching:** comparar orden↔factura (2 vías) u orden↔recepción↔factura (3 vías), tolerancias de cantidad/precio [E10].
- **Pago y aplicación:** registrar salida de fondos y asignarla a una o varias obligaciones; la aplicación puede ser posterior [E03, E04].
- **Conciliación bancaria:** cruzar registro contable con extracto, sin recrear el pago original [E05, E11, E17].

**Variantes [D]:** servicios sin recepción física; factura recibida antes o sin orden si se permite; recibos e invoices parciales; excepción aprobada ante discrepancia [E01, E02, E09, E10]. No hay un orden rígido universal para todas las empresas.

### D2. Caja/POS: sesión y liquidación [D: E07, E12, E18]

```mermaid
flowchart TD
    A[Apertura de caja / turno] --> B[Base y medios declarados]
    B --> C[Operaciones de venta / cobro]
    C --> D{Otros movimientos?}
    D -->|Sí| E[Ingreso / egreso / retiro / devolución]
    E --> C
    D -->|No| F[Declaración física por medio]
    F --> G[Comparar esperado vs declarado]
    G --> H{Diferencia?}
    H -->|Sí| I[Investigar / autorizar / registrar]
    H -->|No| J[Cierre]
    I --> J
```

- **Inicio:** identificación de sesión, operador/caja, punto de venta, hora y fondo/base inicial.
- **Durante turno:** cobros por medio, devoluciones, gastos operativos, depósitos/retiros, transferencia entre responsables cuando corresponda [A].
- **Cierre:** comparar **esperado por medio** con **declarado/contado**, registrar desviaciones y responsables.
- **Después:** depositar dinero, verificar fondos electrónicos y conciliar bancos son procesos distintos del cierre físico [A].
- **Variante documentada:** Dynamics Commerce distingue *tender declaration*, *blind close*, *close shift* y otras operaciones. ERPNext registra valores iniciales y de cierre por medio en POS Opening/Closing Entry [E07, E12]. No se deben copiar sus estados como estándar único.

### D3. Cuentas por cobrar y conciliación [D: E03, E04, E05, E11, E15]

1. Emitir documento que establece deuda, si el flujo lo requiere.
2. Recibir fondos y referencia de movimiento.
3. Identificar tercero, empresa, moneda, cuenta y facturas de destino.
4. Aplicar total/parcialmente a la obligación; conservar saldo no asignado.
5. Confirmar transacción en extracto bancario; atender comisiones, reversos y diferencias.

**Distinción clave:** *payment reconciliation* ERPNext asigna pagos existentes a facturas, mientras *bank reconciliation* compara movimientos del sistema con líneas de extracto [E04, E05].

## E. Funciones principales y secundarias

| Principales | Complementarias/condicionales |
|---|---|
| Apertura, movimientos, cierre y diferencias de caja | Denominaciones, cierre ciego, reportes X/Z, retiros, acceso por turno [E07, E12] |
| Registro, aplicación y reversión controlada de pagos | Anticipos, pagos parciales, referencias de bancos, multidivisa [E03, E04] |
| Órdenes, recepción, facturas, cuentas por pagar | Solicitudes, RFQ, proveedores alternativos, cargos adicionales [E01, E02] |
| Movimientos de cuentas y libro mayor | Centros de costo, periodos, reportes y ajustes [E06, E16] |
| Conciliación bancaria y de obligaciones | Reglas automáticas de match y excepciones [E05, E11, E17] |

## F. Entidades empresariales [A, vocabulario candidato]

| Subdominio | Entidades / objetos con identidad | Valor / detalle dependiente |
|---|---|---|
| Organización | Empresa legal, sede, caja física, turno, usuario | Moneda, identificador externo, política |
| Caja | Sesión de caja, movimiento de caja, declaración, diferencia | Denominación, importe, motivo, medio, evidencia |
| Pagos | Pago recibido/emitido, aplicación de pago, cuenta financiera | Identificador bancario, importe, estado de confirmación |
| Compras | Solicitud, orden de compra, línea de orden, recepción, factura | SKU, cantidad, precio, unidad, impuestos |
| Finanzas | Cuenta contable, asiento, línea contable, conciliación | Débito, crédito, dimensiones |
| Contrapartes | Proveedor, cliente (referencia), banco | Términos de pago y referencias |

**[A]** Mismo tercero puede aparecer en CRM como relación comercial y en finanzas como *party* deudora/acreedora: evitar imponer un mismo agregado con todas sus reglas.

## G. Documentos y registros

| Registro | Qué acredita | Qué **no** acredita por sí solo | Fuente |
|---|---|---|---|
| Orden de compra | Compromiso de comprar | Recepción, deuda registrada, pago | [D: E01] |
| Comprobante de recepción | Mercancía física recibida/rechazada | Pago al proveedor | [D: E02] |
| Factura de compra | Cargo del proveedor y obligación al contabilizar | Haber pagado | [D: E01, E06] |
| Comprobante de pago | Movimiento/registro de desembolso o cobro | Que el banco lo haya conciliado | [D: E03, E05] |
| Línea de extracto | Movimiento reportado por el banco | Imputación correcta a una factura | [D: E05, E11] |
| Apertura/cierre POS | Sesión, fondos iniciales y declarados | Conciliación bancaria definitiva | [D: E07, E12] |
| Asiento contable | Reconocimiento contable de hecho | Documento comercial/físico original | [D: E06, E16] |
| Vale de gasto con firmas | **Requisito potencial HOLAMIGO [P]**: quién entrega/recibe, monto, fecha, motivo, soporte | **No probado como exigencia general o fiscal** | [P: validar con negocio y DIAN] |

## H. Operaciones y transacciones

**Operaciones (intenciones del usuario) [A]:** abrir caja; registrar cobro; solicitar egreso; autorizar egreso; entregar efectivo; declarar denominaciones; cerrar turno; crear orden; registrar recepción parcial; aceptar/rechazar líneas; registrar factura; verificar tolerancias; programar pago; asignar pago a factura; conciliar extracto; revertir mediante documento controlado.

**Efectos diferenciados [D: E01, E02, E03, E06, E10]:**
- **Orden:** compromiso, sin débito/crédito general por sí sola en el flujo ERPNext descrito.
- **Recepción:** cantidad física; en inventario perpetuo puede generar reconocimiento transitorio de stock recibido no facturado.
- **Factura:** cuenta por pagar/cobrar y reconocimiento contable configurado.
- **Pago:** afecta efectivo/banco y saldo de obligación, según imputación.
- **Conciliación:** correspondencia con movimiento existente; no es una segunda venta, factura ni pago.

## I. Estados y ciclos de vida

**Estados del proveedor [D]:** ERPNext Sales Invoice distingue `Draft`, `Unpaid`, `Overdue`, `Partly Paid`, `Paid`, `Cancelled` y otros; el POS usa sesiones de apertura/cierre; Dynamics Finance usa estados de extracto y conciliación [E07, E11, E15]. **No reutilizar literalmente estos conjuntos para otras entidades.**

**Modelo conceptual propuesto [A] (no representa una implementación de ERPNext):**

```mermaid
stateDiagram-v2
    [*] --> Abierta: Abrir sesion de caja
    Abierta --> EnRevision: Declarar valores
    EnRevision --> Abierta: Reabrir para correccion autorizada
    EnRevision --> Cerrada: Confirmar cierre
    Cerrada --> [*]
```

Mantener un ciclo aparte para **Pago** (`registrado` → `confirmación pendiente` → `confirmado`, o `rechazado/reversado`) y otro para **Factura** (`borrador` → `registrada` → `parcialmente pagada` → `saldada`). Son **candidatos [A]**; la existencia de una confirmación externa depende del método/canal y no se debe asumir que una foto de transferencia implica pago bancario confirmado.

## J. Validaciones y reglas de negocio

| Regla estudiada | Soporte / carácter | Límite de reutilización |
|---|---|---|
| Debe y haber equilibrados en asiento | [D: E06, E16] | Solo finanzas contables, no toda operación de caja es asiento manual |
| Factura vs. orden y recepción; tolerancia de precio/cantidad | [D: E09, E10, E13] | Servicios, gastos y bienes siguen políticas distintas |
| Un pago existente puede aplicarse a varias facturas y viceversa | [D: E04] | Requiere reglas de cuenta, tercero, moneda y saldos |
| No aplicar más dinero que saldo disponible | [D: E04] | No equivale a comparar arqueo físico |
| Validar extracto (cuenta, moneda, continuidad, sumatoria) | [D: E11] | No corresponde al control del cajón físico |
| No contar dos veces la misma recepción en el pedido | [A, derivado de E02/E10] | Depende de cantidades, unidades y enlaces de línea |
| Diferencia de caja requiere explicación/aprobación | [A/P: política por definir] | Umbrales, permisos y reglas son específicos de negocio |
| Comprobante de egreso con fecha, motivo y firmas | [P] | Requisito propuesto para HOLAMIGO, no norma general verificada |
| Cambio de pago/contabilidad después de contabilizar | [D: E06, E16] | Debe respetar reversos/correcciones en producto y normas locales |

## K. Excepciones y errores operativos

| Excepción | Respuesta operativa observada o propuesta |
|---|---|
| Factura del proveedor mayor a orden o mercancía recibida | Marcar discrepancia; tolerancia, aprobación o corrección [D: E10, E13] |
| Compra llega parcialmente o dañada | Registrar aceptado/rechazado; continuar parcial o tramitar devolución [D: E02] |
| Pago registrado sin factura específica | Conciliación de pagos, **no** segundo pago [D: E04] |
| Transferencia informada sin constancia bancaría | Estado **pendiente de verificación** [A/P; depende del medio] |
| Diferencia entre efectivo esperado y contado | Investigar movimientos, egresos, retiros, denominaciones; documentar [A] |
| Extracto contiene tarifa, interés o transferencia no identificada | Registrar/revisar operación pertinente y conciliar [D: E05, E11] |
| Doble factura/pago por repetición de operación | Verificación de documentos/referencias y política de duplicados [A/P] |
| Cambio después de documento contabilizado | Corrección, enmienda o reverso controlado, no borrado informal [D: E06, E16] |
| Periodo cerrado, moneda distinta o tercero equivocado | Rechazo y canal de corrección según política/versión [A; E11, E13] |

## L. Relaciones con otros sistemas

```mermaid
flowchart LR
    CRM[CRM: contraparte comercial] --> ORD[OMS: pedido]
    ORD --> INV[ERP: factura / saldo]
    ORD --> WH[WMS: salida fisica]
    PR[ERP: compra] --> WH
    WH --> PR
    INV --> PAY[ERP: pago / conciliacion]
    BANK[Banco / extracto] --> PAY
```

- **ERP↔WMS:** orden y factura no sustituye registro de ingreso/salida física; WMS provee cantidades y eventos relevantes [D: E01, E02, W07].
- **ERP↔OMS:** un pedido puede estar entregado pero no facturado, o facturado pero no entregado [D: O04].
- **ERP↔CRM:** cliente comercial y su historial de relaciones no equivalen a cuenta contable de cobro [A; C01, E06].
- **ERP↔bancos/POS/fiscal:** integración depende de proveedores, métodos y jurisdicción [P].

## M. Funcionalidades configurables

| Parámetro | Documentación | Riesgo si se universaliza |
|---|---|---|
| Exigir orden de compra y/o recepción antes de factura | [D: E09] | Bloquea gastos sin mercancía |
| Tolerancia de cantidad/precio por entidad/artículo | [D: E10, E13] | Puede autorizar pagos excesivos |
| Medios de pago permitidos por POS | [D: E08] | Métodos diferentes por sede/mercado |
| Reglas de conciliación bancaria | [D: E11] | Coincidencias falsas por referencia o importe |
| Modelo y permisos de turnos de caja | [D: E07, E12] | No todas las tiendas operan un cajón por cajero |
| Flujo de autorización de egresos, umbrales, firmas | [P] | No es función idéntica entre proveedores ni norma universal |
| Moneda, cuentas, impuestos y dimensiones | [D: E06, E16] | Necesitan asesoría y parametrización local |

## N. Funcionalidades que necesitan lógica propia en HOLAMIGO

**Propuestas [A], no funcionalidades que se afirme que faltan en los productos estudiados:**

1. **Arqueo operativo:** calcular por sesión y medio `esperado = base + entradas - salidas - retiros ± ajustes autorizados`, distinguiendo efectivo de otros medios; no dar por hecho que una transferencia aparece en el banco.
2. **Comprobante de egreso:** razón, beneficiario, responsable, entrega/recepción y evidencias; definir si firmas digitales/manuscritas tienen valor jurídico **[P]**.
3. **Clasificación de movimiento:** separar compra al contado, gasto operativo, anticipo, devolución de cliente, pago a proveedor, retiro de caja y base para siguiente turno; mismo signo monetario ≠ mismo significado.
4. **Aplicaciones parciales:** referencia cruzada entre pago y documento, sumas asignadas y remanentes, sin duplicar dinero.
5. **Motor de discrepancias:** comparar cantidades/importe y crear trabajo de revisión, sin aprobación implícita por coincidencia numérica.
6. **Puente hacia inventario:** aceptar confirmación de recepción como hecho fuente, sin pretender que una orden crea existencias.
7. **Trazabilidad:** preservar autor, instante, comprobante y razón de corrección; política de inmutabilidad y retención **[P]**.

## 2. Microapps candidatas y límites DDD [A]

## 2.1 Matriz: práctica general vs. función particular de proveedor

La columna **General** expresa una capacidad o control de negocio que puede modelarse independientemente del producto. La columna **Proveedor** identifica cómo aparece en una documentación concreta; **no** implica que el nombre, estado, regla o disponibilidad sea portable a HOLAMIGO.

| Tema | General / portable como concepto [A] | Función particular documentada [D] | No asumir |
|---|---|---|---|
| Compra de bienes | Separar compromiso, recepción física, factura y pago | ERPNext documenta `Purchase Order → Purchase Receipt → Purchase Invoice → Payment Entry` y cantidades pendientes | Que todo proveedor use esos documentos o que la orden contabilice |
| Compra de servicios | Puede omitirse recepción de stock; conservar aprobación y obligación | ERPNext documenta orden opcional → factura → pago para servicios | Que una compra de servicios no necesite evidencia de cumplimiento |
| Recepción parcial | Registrar cantidades aceptadas, rechazadas y pendientes por línea | ERPNext permite varios comprobantes de recepción y mantiene saldo abierto [E01, E02] | Que “recibido” sea binario o que cierre revierta stock |
| Matching | Comparar compromiso, hecho recibido y cargo; definir tolerancias y excepciones | Dynamics 365 Finance implementa matching de 2/3 vías y tolerancias [E10]; Oracle valida variaciones y aplica holds [E13] | Que la tolerancia sea contable, legal o igual entre proveedores |
| Pago | Registrar movimiento de fondos, contraparte, cuenta, moneda, aplicación y reverso | ERPNext distingue Payment Entry de Journal Entry y admite anticipos/no asignados [E03] | Que un comprobante o captura pruebe liquidación bancaria |
| Aplicación de pago | Asignar total o parcialmente un pago a obligaciones y mantener remanente | ERPNext Payment Reconciliation enlaza pagos existentes con facturas [E04] | Que conciliar pago y conciliar banco sean la misma operación |
| Conciliación bancaria | Comparar extracto contra movimientos internos y explicar diferencias | ERPNext y Dynamics 365 documentan importación, reglas, coincidencias y diferencias [E05, E11]; Oracle admite 1:1, 1:N, N:1 y N:M [E17] | Que toda línea del extracto genere automáticamente un pago |
| Caja / POS | Abrir sesión, registrar medios, declarar contado, comparar esperado vs. declarado y cerrar | Dynamics 365 Commerce documenta tender declaration, blind close y close shift [E12]; ERPNext documenta apertura/cierre POS [E07] | Que “turno”, “caja”, “terminal” y “cajero” sean el mismo agregado |
| Contabilidad | Reconocer efectos en cuentas, dimensiones, periodos y correcciones auditables | ERPNext documenta GL entries, Journal Entry y equilibrio debe=haber [E06, E16] | Que toda microapp de caja deba ser un libro mayor completo |
| Roles | Segregar captura, aprobación, ejecución, revisión y auditoría | Los proveedores ofrecen permisos/workflows configurables [E03, E07, E10] | Que los roles nominales del proveedor sean el modelo organizacional de HOLAMIGO |
| Estados | Modelar ciclos independientes para compra, recepción, factura, pago, caja y conciliación | Cada producto define sus propios estados y transiciones [E01, E07, E15] | Reutilizar literalmente `Draft`, `Paid`, `Closed` o `Cancelled` |
| Taxonomía de procesos | Clasificar actividades y límites antes de diseñar módulos | APQC PCF sirve como marco de clasificación adaptable, no como receta de producto [F01] | Que APQC defina entidades, pantallas o requisitos HOLAMIGO |
| Límites de microapps | Separar capacidades con lenguaje e invariantes propios | Microsoft describe análisis de dominio y bounded contexts como trabajo de diseño, no separación mecánica [F02] | Que cada microapp deba ser un microservicio o tener base propia |

**Lectura recomendada de la matriz:** construir HOLAMIGO desde los conceptos de la columna General; usar la columna Proveedor como evidencia comparativa y fuente de casos límite. La implementación final requiere entrevistas, escenarios y validación contra la edición/versión elegida.

| Microapp candidata | Responsabilidad única | **No** debe decidir |
|---|---|---|
| Arqueo de caja | Abrir, registrar movimientos/denominaciones, comparar, cerrar | Estado bancario definitivo; registro fiscal de ventas |
| Control de egresos | Solicitar, aprobar, evidenciar gasto o retiro | Contabilización general sin reglas contables |
| Pagos y conciliación | Registrar cobros/pagos, aplicaciones y cotejo externo | Existencia física de mercancía |
| Compras pequeñas | Solicitar, ordenar, seguir recepción y factura | Conteo físico autónomo o despacho OMS |
| Cuentas por pagar básicas | Saldos y vencimientos desde facturas válidas | Autoaceptar facturas con diferencias |

**Contextos candidatos:** `CajaOperativa`, `Pagos`, `Compras`, `Obligaciones`, `Contabilidad`. El mismo nombre “movimiento” tiene diferentes invariantes en cada uno. **No** implica cinco bases de datos ni cinco servicios de infraestructura. Ver [05-COMPARATIVE-ANALYSIS.md](05-COMPARATIVE-ANALYSIS.md).

## 3. Caso de prueba del modelo (hipotético, no extraído de un proveedor)

Una tienda recibe 8 de 10 unidades solicitadas, factura del proveedor por 10, paga anticipadamente parte y registra un retiro de caja para transporte. **Debe ser posible** identificar por separado: 10 comprometidas, 8 recibidas (tal vez 1 rechazada), 10 facturadas pero con discrepancia, parte pagada, efectivo retirado y diferencia de caja final. Si el sistema usa un solo estado `completado`, pierde información crítica.

## 4. Pendientes para entrevistas y pruebas [P]

- ¿El cajón, turno, terminal, sede o empleado es dueño de los movimientos? ¿Cierre ciego o visible? ¿Base de arrastre al siguiente turno?
- ¿Quién autoriza egresos/compra urgente? ¿Qué firma, soporte y comprobante son exigibles en el país y en ese negocio?
- ¿Qué pagos electrónicos son **reportados**, **verificados** o **conciliados** y con qué evidencia?
- ¿Se permite facturar/pagar sin recepción? ¿Tolerancia de precio/cantidad? ¿Cómo registrar compras de servicios?
- ¿Se necesita contabilidad de doble partida propia o solo registros operativos exportables? **No asumir** que la microapp es un ERP contable.

**Fuentes clave:** [E01], [E02], [E03], [E04], [E05], [E06], [E07], [E09], [E10], [E11], [E12], [E13], [E17], [E18]. Enlaces completos en §6.

## 6. Referencias oficiales consultadas

Las siguientes referencias son las fuentes primarias que sustentan las afirmaciones marcadas `[D]`. Las páginas de proveedor describen funciones de ese producto y versión; no son normas universales. Las afirmaciones `[A]` son síntesis del modelo de dominio y las `[P]` quedan abiertas.

### ERPNext / Frappe

- **E01 — [Introduction to Buying Module](https://docs.frappe.io/erpnext/buying):** ciclos de compra, bienes, servicios, documentos directos, recepción/factura parcial y efectos diferenciados.
- **E02 — [Purchase Receipt](https://docs.frappe.io/erpnext/purchase-receipt):** recepción física, parcialidades, cantidades rechazadas y cierre/retorno.
- **E03 — [Payment Entry](https://docs.frappe.io/erpnext/payment-entry):** cobros, pagos, transferencias internas, anticipos, asignación a facturas y diferencia frente a Journal Entry.
- **E04 — [Payment Reconciliation](https://docs.frappe.io/erpnext/payment-reconciliation):** aplicación de pagos existentes a facturas y saldos.
- **E05 — [Bank Reconciliation](https://docs.frappe.io/erpnext/bank-reconciliation):** comparación de extracto y movimientos, fechas de compensación, cargos, intereses y diferencias.
- **E06 — [Accounting Entries](https://docs.frappe.io/erpnext/accounting-entries):** documentos que generan efectos en libro mayor, inventario, ingresos, obligaciones y efectivo.
- **E07 — [POS Workflows](https://docs.frappe.io/erpnext/pos-workflows):** apertura, operación y cierre de sesión POS.
- **E08 — [POS Profile](https://docs.frappe.io/erpnext/pos-profile):** medios de pago y configuración del perfil POS.
- **E09 — [Buying Settings](https://docs.frappe.io/erpnext/buying-settings):** controles de orden/recepción, tolerancias y excepciones.
- **E15 — [Sales Invoice](https://docs.frappe.io/erpnext/sales-invoice):** cuenta por cobrar, pagos y estados de factura.
- **E16 — [Journal Entry](https://docs.frappe.io/erpnext/journal-entry):** ajustes, transferencias y equilibrio de débitos/créditos.

### Microsoft Dynamics 365

- **E10 — [Accounts payable invoice matching overview](https://learn.microsoft.com/en-us/dynamics365/finance/accounts-payable/accounts-payable-invoice-matching):** matching de 2/3 vías, discrepancias, cargos y tolerancias.
- **E11 — [Reconcile bank statements by using advanced bank reconciliation](https://learn.microsoft.com/en-us/dynamics365/finance/cash-bank-management/reconcile-bank-statements-advanced-bank-reconciliation):** importación, validación y reglas de coincidencia; la propia página advierte diferencias según la función moderna activada.
- **E12 — [Online and offline point of sale (POS) operations](https://learn.microsoft.com/en-us/dynamics365/commerce/pos-operations):** operaciones configurables de POS, declaración de medios, blind close, close shift y reportes X/Z.
- **E18 — [Financial reconciliation in retail stores](https://learn.microsoft.com/en-us/dynamics365/commerce/fin-recon):** revisión y conciliación financiera de tiendas/turnos.

### Oracle Fusion

- **E13 — [How Invoices Are Validated](https://docs.oracle.com/en/cloud/saas/financials/26a/fappp/how-invoices-are-validated.html):** validación previa al pago/contabilización, impuestos, tolerancias y holds por excepciones.
- **E17 — [How You Manually Reconcile a Bank Statement](https://docs.oracle.com/en/cloud/saas/financials/26b/faofc/how-you-manually-reconcile-a-bank-statement.html):** conciliación 1:1, 1:N, N:1 y N:M y tratamiento de errores bancarios.

### SAP, APQC y diseño de dominio

- **E14 — [SAP S/4HANA Cloud — My Purchasing Document Items](https://help.sap.com/docs/SAP_S4HANA_CLOUD/0e602d466b99490187fcbb30d1dc897c/266293457a7840d0b05e98b78fc99898.html):** referencia de trazabilidad de documentos de compras. **Pendiente de verificación detallada:** el portal no expuso contenido legible en esta navegación.
- **F01 — [APQC Process Classification Framework (PCF), Cross-Industry](https://www.apqc.org/resource-library/resource-listing/apqc-process-classification-framework-pcf-cross-industry-pdf-12):** taxonomía de procesos adaptable; no se asignan códigos específicos sin revisar la edición objetivo.
- **F02 — [Microsoft Azure Architecture: Use domain analysis to model microservices](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/domain-analysis):** análisis de dominio, límites, acoplamiento y evolución de contextos; no prescribe microservicios.

## 7. Límites de evidencia y pendientes

- **Pendiente de verificación:** requisitos fiscales, contables, de firma, conservación, factura electrónica, retenciones y soportes aplicables en Colombia; requieren fuentes DIAN/normativas vigentes y asesoría local.
- **Pendiente de verificación:** qué es exactamente “cierre de caja” para HOLAMIGO (cajón, terminal, turno, sede o persona), quién aprueba diferencias y cómo se trata el efectivo de arrastre.
- **Pendiente de verificación:** si una transferencia se considera reportada, confirmada o conciliada; qué evidencia y proveedor externo lo prueban.
- **Pendiente de verificación:** política de compras sin orden/recepción, tolerancias, compras urgentes, servicios, anticipos y pagos a terceros.
- **Pendiente de verificación:** versión/edición/licencia de cada ERP de comparación y disponibilidad efectiva de las funciones citadas.
- No hubo entrevistas, pruebas en entornos productivos ni validación de configuración de un cliente real. No se hicieron afirmaciones de costo, licencia, rendimiento o cumplimiento legal.
