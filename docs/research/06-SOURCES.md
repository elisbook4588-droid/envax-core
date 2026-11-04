# HOLAMIGO CORE · Fase 1 · 06 — Fuentes consolidadas

**Corte:** 2026-11-03. Este índice consolida los enlaces usados en `01-ERP.md`, `02-WMS.md`, `03-OMS.md` y `04-CRM.md`, elimina duplicados y mantiene el contexto de uso. Son fuentes primarias del proveedor, salvo las taxonomías/arquitectura indicadas. La disponibilidad, contenido y versión deben revalidarse antes de una decisión contractual o de cumplimiento.

## Convención

- **[V]** fuente particular de proveedor: evidencia de una capacidad, estado, pantalla o configuración.
- **[T]** taxonomía o guía de clasificación/diseño: ayuda a ordenar, no define el dominio.
- **[G]** práctica general sintetizada desde varias fuentes/documentos; no es una afirmación atribuible a un único proveedor.
- **[P]** referencia dudosa, versión no confirmada, contenido no legible o pendiente de validar.

Los nombres `[E##]`, `[O##]`, `[W##]`, `[C##]` son identificadores locales de los documentos de entrada; no son IDs oficiales externos. Un enlace repetido aparece una sola vez y conserva todos los contextos.

## 1. ERPNext / Frappe

| ID | Referencia | Contexto consolidado |
|---|---|---|
| F01 | [Buying](https://docs.frappe.io/erpnext/buying) | [V][ERP] ciclo procure-to-pay, bienes/servicios, documentos y parcialidades. |
| F02 | [Purchase Receipt](https://docs.frappe.io/erpnext/purchase-receipt) | [V][ERP/WMS] recepción física, parcialidades, rechazados y retorno. |
| F03 | [Payment Entry](https://docs.frappe.io/erpnext/payment-entry) | [V][ERP/OMS] cobros, pagos, transferencias, anticipos y aplicación. |
| F04 | [Payment Reconciliation](https://docs.frappe.io/erpnext/payment-reconciliation) | [V][ERP] aplicación de pagos existentes a facturas y saldos. |
| F05 | [Bank Reconciliation](https://docs.frappe.io/erpnext/bank-reconciliation) | [V][ERP] cotejo de extracto, cargos, intereses y diferencias. |
| F06 | [Accounting Entries](https://docs.frappe.io/erpnext/accounting-entries) | [V][ERP/OMS] efectos en libro mayor, inventario, ingresos, obligaciones y efectivo. |
| F07 | [POS Workflows](https://docs.frappe.io/erpnext/pos-workflows) | [V][ERP] apertura, operación y cierre de sesión POS. |
| F08 | [POS Profile](https://docs.frappe.io/erpnext/pos-profile) | [V][ERP] medios de pago y configuración POS. |
| F09 | [Buying Settings](https://docs.frappe.io/erpnext/buying-settings) | [V][ERP] exigencia de orden/recepción, tolerancias y excepciones. |
| F10 | [Sales Invoice](https://docs.frappe.io/erpnext/sales-invoice) | [V][ERP] cuenta por cobrar, pagos y estados de factura. |
| F11 | [Journal Entry](https://docs.frappe.io/erpnext/journal-entry) | [V][ERP] ajustes, transferencias y equilibrio de débitos/créditos. |
| F12 | [Warehouse](https://docs.frappe.io/erpnext/v14/user/manual/en/stock/warehouse) | [V][WMS] jerarquía de almacenes/ubicaciones. **[P]** URL y versión v14 requieren validar vigencia objetivo. |
| F13 | [Stock Entry](https://docs.frappe.io/erpnext/stock-entry) | [V][WMS] receipt, issue, transfer y repack; cancelación/amendment. |
| F14 | [Pick List](https://docs.frappe.io/erpnext/pick-list) | [V][WMS] selección de existencias, FIFO/lotes según configuración. |
| F15 | [Packing Slip](https://docs.frappe.io/erpnext/packing-slip) | [V][WMS/OMS] bultos, contenidos, pesos y entregas parciales. |
| F16 | [Sales Order](https://docs.frappe.io/erpnext/sales-order) | [V][OMS] estados de pedido, entregado/facturado, hold, cierre y cancelación. |
| F17 | [Delivery Note](https://docs.frappe.io/erpnext/delivery-note) | [V][OMS/WMS] entrega/remisión y vínculo con preparación. |
| F18 | [Difference between Lead, Contact, and Customer](https://docs.frappe.io/erpnext/difference_between_lead_contact_and_customer) | [V][CRM/OMS] distinción entre prospecto, contacto y cliente. |
| F19 | [Introduction to CRM](https://docs.frappe.io/erpnext/CRM) | [V][CRM] flujo y objetos CRM. |
| F20 | [Lead](https://docs.frappe.io/erpnext/lead) | [V][CRM] lead, seguimiento, estados y conversión. |
| F21 | [Opportunity](https://docs.frappe.io/erpnext/opportunity) | [V][CRM] oportunidad, etapas, métricas y cierre. |
| F22 | [Contact](https://docs.frappe.io/erpnext/contact) | [V][CRM] contactos y relaciones comerciales. |
| F23 | [CRM Settings](https://docs.frappe.io/erpnext/crm_settings) | [V][CRM] auto-creación, duplicados, auto-cierre y comunicaciones. **[P]** El documento de entrada señala posible retiro del módulo CRM en v17; confirmar en la versión evaluada. |
| F24 | [SAP Sales Mobile Apps PDF](https://help.sap.com/doc/41fddcfe2a0c4e009fb5d08ec8bf5620/CSS_SHIP/en-US/CX_NG_CSS_SalesMobileApps_1.pdf) | [V][CRM] referencia usada para cuenta/contacto y conversión comercial. **[P]** PDF y edición deben validarse. |

## 2. Microsoft Dynamics 365

| ID | Referencia | Contexto consolidado |
|---|---|---|
| M01 | [Accounts payable invoice matching overview](https://learn.microsoft.com/en-us/dynamics365/finance/accounts-payable/accounts-payable-invoice-matching) | [V][ERP] matching de dos/tres vías, discrepancias y tolerancias. |
| M02 | [Advanced bank reconciliation](https://learn.microsoft.com/en-us/dynamics365/finance/cash-bank-management/reconcile-bank-statements-advanced-bank-reconciliation) | [V][ERP] importación, validación y reglas de coincidencia. |
| M03 | [POS operations](https://learn.microsoft.com/en-us/dynamics365/commerce/pos-operations) | [V][ERP] tender declaration, blind close, close shift y reportes. |
| M04 | [Financial reconciliation in retail stores](https://learn.microsoft.com/en-us/dynamics365/commerce/fin-recon) | [V][ERP] revisión/conciliación financiera de tienda y turnos. |
| M05 | [Warehouse management overview](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-management-overview) | [V][WMS/OMS] trabajo de almacén, picking y excepciones. |
| M06 | [Inbound load handling](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/inbound-load-handling) | [V][WMS] recepción por carga/license plate/ítem y muelle. |
| M07 | [Cycle counting](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/cycle-counting) | [V][WMS] generación, captura y revisión de diferencias. |
| M08 | [Location directives](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/create-location-directive) | [V][WMS] reglas de ubicación para put/pick/replenishment. |
| M09 | [Work policies](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/warehouse-work-policies) | [V][WMS] políticas de trabajo y excepciones operativas. |
| M10 | [Packing work](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/packing-work) | [V][WMS/OMS] contenedores outbound y envíos parciales. |
| M11 | [Manage order holds](https://learn.microsoft.com/en-us/dynamics365/supply-chain/sales-marketing/tasks/manage-order-holds) | [V][OMS] bloqueos por dirección, pago o crédito y liberación. |
| M12 | [Sales returns](https://learn.microsoft.com/en-us/dynamics365/supply-chain/sales-marketing/sales-returns) | [V][OMS] ingreso, inspección y acciones de devolución. |
| M13 | [Sales and marketing overview](https://learn.microsoft.com/en-us/dynamics365/supply-chain/sales-marketing/overview-sales-marketing) | [V][OMS] contexto de ventas, pedidos y marketing. |
| M14 | [Sales transactions](https://learn.microsoft.com/en-us/dynamics365/sales/sales-transactions) | [V][CRM/OMS] quote/order/invoice y transacciones comerciales. |
| M15 | [Qualify and convert a lead](https://learn.microsoft.com/en-us/dynamics365/sales/qualify-lead-convert-opportunity-sales) | [V][CRM] cualificación y conversión de lead. |
| M16 | [Opportunity management overview](https://learn.microsoft.com/en-us/dynamics365/sales/opportunity-management-overview) | [V][CRM] oportunidades y gestión comercial. |
| M17 | [Opportunity stages](https://learn.microsoft.com/en-us/dynamics365/sales/move-opportunity-stages) | [V][CRM] etapas Qualify/Develop/Propose/Close y resultados. |
| M18 | [Manage activities](https://learn.microsoft.com/en-us/dynamics365/sales/manage-activities) | [V][CRM] actividades de seguimiento. |
| M19 | [Timeline activities](https://learn.microsoft.com/en-us/dynamics365/sales/timeline-activities) | [V][CRM] línea temporal y actividades. |
| M20 | [Accounts and contacts](https://learn.microsoft.com/en-us/dynamics365/sales/accounts-contacts) | [V][CRM] cuenta/contacto y asociación. |
| M21 | [Relationship analytics](https://learn.microsoft.com/en-us/dynamics365/sales/relationship-analytics-overview) | [V][CRM] analítica de relación basada en actividad. |
| M22 | [Dynamics 365 Sales overview](https://learn.microsoft.com/en-us/dynamics365/sales/overview) | [V][CRM] referencia general del producto usada para contextualizar capacidades. **[P]** verificar que la URL y edición sigan siendo la referencia objetivo. |
| M23 | [Manage warehouse workers](https://learn.microsoft.com/en-us/dynamics365/supply-chain/warehousing/manage-warehouse-workers) | [V][WMS] roles/trabajadores y separación de funciones. |

## 3. Oracle Fusion

| ID | Referencia | Contexto consolidado |
|---|---|---|
| O01 | [How invoices are validated](https://docs.oracle.com/en/cloud/saas/financials/26a/fappp/how-invoices-are-validated.html) | [V][ERP] validación de facturas, impuestos, tolerancias y holds. **[P]** URL usa release 26a. |
| O02 | [Manual bank-statement reconciliation](https://docs.oracle.com/en/cloud/saas/financials/26b/faofc/how-you-manually-reconcile-a-bank-statement.html) | [V][ERP] conciliación 1:1, 1:N, N:1 y N:M. **[P]** URL usa release 26b. |
| O03 | [Order Management statuses](https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26a/fauom/order-management-statuses.html) | [V][OMS] estados separados de pedido, línea, orquestación y tarea. |
| O04 | [How order-management processes change orders](https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26a/fauom/how-order-management-processes-change-orders.html) | [V][OMS] restricciones, cambios y compensación de orquestación. |
| O05 | [Monitor order fulfillment](https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26d/fauom/monitor-order-fulfillment.html) | [V][OMS] seguimiento de fulfillment. **[P]** URL usa release 26d. |
| O06 | [Task services](https://docs.oracle.com/en/cloud/saas/supply-chain-and-manufacturing/26d/faiom/task-services.html) | [V][OMS] tareas de schedule/reserve/ship/invoice y orquestación. **[P]** release 26d. |
| O07 | [Overview of opportunities](https://docs.oracle.com/en/cloud/saas/sales/oasal/overview-of-opportunities.html) | [V][CRM] oportunidades y automatización de ventas. |
| O08 | [Overview of activities](https://docs.oracle.com/en/cloud/saas/sales/oasal/overview-of-activities.html) | [V][CRM] actividades, agenda y seguimiento. |
| O09 | [Sales Automation implementation guide](https://docs.oracle.com/cd/G24923_01/trans/F77845-23/implementing-sales.pdf) | [V][CRM] métodos, etapas y configuración de Sales Automation. **[P]** PDF/edición debe confirmarse. |

## 4. SAP

| ID | Referencia | Contexto consolidado |
|---|---|---|
| S01 | [S/4HANA Cloud — My Purchasing Document Items](https://help.sap.com/docs/SAP_S4HANA_CLOUD/0e602d466b99490187fcbb30d1dc897c/266293457a7840d0b05e98b78fc99898.html) | [V][ERP] trazabilidad de documentos de compra. **[P]** el documento de entrada no expuso contenido legible en la navegación. |
| S02 | [EWM inbound delivery process](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/f41048b9ca054326bb9774db1d46e866/88ad54fa2c9044b7b5406a511783589e.html) | [V][WMS] inbound delivery, goods receipt, warehouse task y confirmación. |
| S03 | [EWM warehouse request](https://help.sap.com/docs/SAP_EXTENDED_WAREHOUSE_MANAGEMENT/25cf88dfa94c49e4a440f3f1d752b8a1/39cecb53ad377114e10000000a174cb4.html?version=7.0.2) | [V][WMS] mensajes externos y solicitudes de almacén. **[P]** query/version 7.0.2 requiere validar alcance. |
| S04 | [Physical inventory](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/7a6fc3d598d140b0988065937035fff6/4cb4e7d54c1f1921e10000000a15822b.html) | [V][WMS] inventario físico, cycle counting y posteo de diferencias. |
| S05 | [Work center](https://help.sap.com/docs/SAP_SUPPLY_CHAIN_MANAGEMENT/7a6fc3d598d140b0988065937035fff6/d1cccb53ad377114e10000000a174cb4.html) | [V][WMS] packing, pesaje, conteo e inspección. |
| S06 | [Customer Returns Processing](https://help.sap.com/docs/SAP_S4HANA_ON-PREMISE/7b24a64d9d0941bda1afa753263d9e39/ef17554b70b946e588cf4fb378fa4622.html) | [V][OMS] devolución, recepción, inspección, disposición y crédito/reemplazo. **[P]** URL es on-premise; no extrapolar a SAP Cloud. |
| S07 | [Create opportunities](https://help.sap.com/docs/sap-cloud-for-customer/intelligent-sales-add-on-for-sap-sales-cloud-b4bb2e0a5bec4458a22bb0da507eb906/create-opportunities) | [V][CRM] fases, estados y resultado de oportunidades. |
| S08 | [Contacts and sales team members](https://help.sap.com/docs/CX_NG_SALES/ea5ff8b9460a43cb8765a3c07d3421fe/995f549f453148588e8ab561e4fea875.html) | [V][CRM] contactos y equipo de ventas en oportunidad. |
| S09 | [Accounts and sales/activity history](https://help.sap.com/docs/CX_CNS_ESM/f1437ed0c63b464983503b1a1dc6af8a/7fffce52cb6f490f8f9e6ee6fc0b6a7d.html) | [V][CRM] cuentas e historial comercial/actividad. |
| S10 | [Lead routing](https://help.sap.com/docs/help/23ec04ee830846958605622f27ff5c3d/568c91c0b05049e58870220dcf555eae.html) | [V][CRM] ruteo/asignación configurable de leads. |

## 5. APQC y diseño de dominio

| ID | Referencia | Contexto consolidado |
|---|---|---|
| A01 | [Process Classification Framework FAQ](https://www.apqc.org/process-frameworks/pcf-faqs) | [T][ERP/CRM] APQC PCF como marco de clasificación, no modelo de datos. |
| A02 | [Process Frameworks](https://www.apqc.org/process-frameworks) | [T][OMS] clasificación de procesos y comparación. |
| A03 | [PCF Cross-Industry PDF](https://www.apqc.org/resource-library/resource-listing/apqc-process-classification-framework-pcf-cross-industry-pdf-12) | [T][ERP] marco cross-industry. **[P]** códigos/edición objetivo no fueron fijados. |
| A04 | [PCF Business Rules PDF](https://www.apqc.org/sites/default/files/files/PCF%20Collateral/PCF%20Business%20Rules.pdf) | [T][WMS/OMS] reglas para usar una taxonomía; no especificación de producto. |
| A05 | [Microsoft Azure — Use domain analysis to model microservices](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/domain-analysis) | [T][ERP] análisis de dominio, acoplamiento y bounded contexts; no prescribe microservicios. |
| A06 | [APQC PCF one-pager (March 2016)](https://www.apqc.org/sites/default/files/files/PCF%20One-Pager%20March%202016.pdf) | [T][CRM] referencia introductoria de clasificación de procesos. **[P]** documento antiguo; no usar como edición normativa vigente sin confirmar. |

## 6. Huecos de evidencia

Estas fuentes no prueban por sí solas: requisitos fiscales colombianos, DIAN, firma/retención/conservación, políticas de HOLAMIGO, disponibilidad de una licencia concreta, rendimiento, costos, integración real, operación offline, ni que una capacidad de proveedor sea portable. Quedan **[P]** para entrevistas, revisión legal y pruebas en la edición elegida.

También queda pendiente validar que las URLs versionadas de Oracle, SAP, ERPNext v14 y el PDF de Oracle sigan siendo las referencias correctas para la evaluación final. No se inventan enlaces alternativos.
