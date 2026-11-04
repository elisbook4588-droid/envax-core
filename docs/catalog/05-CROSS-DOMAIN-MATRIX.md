# HOLAMIGO CORE — Matriz de capacidades y reutilización

## Criterios

- **A — infraestructura universal:** soporte técnico sin semántica empresarial propia.
- **B — capacidad empresarial reutilizable:** capacidad con contrato y configuración, pero sin decidir reglas de un dominio.
- **C — regla específica:** invariante cuyo significado pertenece a ERP, WMS, OMS o CRM.
- **D — configuración:** política de una empresa, jurisdicción, almacén, canal o rol.
- **E — integración:** adaptador o contrato con un sistema externo.

La clasificación no es un ranking de valor. Una capacidad B puede ser crítica, pero no debe apropiarse de la autoridad C.

## Matriz principal

| Capacidad/grupo | Clase | Propietario | Componible con | Contrato/entrada | Riesgo de generalizar |
|---|---|---|---|---|---|
| IDs, correlación, versiones | A | plataforma | todos | `ContextId`, `EntityId`, `CorrelationId` | bajo si no codifica semántica |
| idempotencia, retry, outbox/inbox | A/B | plataforma/contexto | integraciones | clave + payload + resultado | ocultar errores de negocio |
| auditoría y evidencia | A/B | cada contexto | todos | actor, tiempo, causa, antes/después | confundir log técnico con auditoría legal |
| autorización por rol/atributo | B | contexto + seguridad | todos | acción, actor, scope | hardcodear jerarquías |
| workflow/aprobación configurable | B/D | contexto | compras, ajustes, devoluciones, CRM | política + umbral + autoridad | volver universal una política local |
| ciclo de vida local | B/C | agregado propietario | todos vía eventos | estado + transición + motivo | `Order.status` universal |
| `Money`, `Quantity`, fecha | A/B | contexto consumidor | todos | valor + moneda/UOM | ocultar impuestos/UOM |
| documentos y lineage | B/C | emisor | ERP/OMS/WMS | documento, versión, origen | tratar pedido como factura |
| movimiento tipado | C | ERP o WMS | integración | tipo, origen, destino, motivo | `Movement` universal |
| reserva/asignación | C/B | WMS/OMS según significado | OMS-WMS | demanda, fuente, expiración | confundir reserva con stock físico |
| conciliación | C | ERP | banco/caja/pagos | extracto, regla, diferencia | usarla para cualquier match |
| read model/historial | B | consumidor | CRM/operación | refs, snapshot, freshness | presentarlo como autoridad |
| clientes/contactos | C | CRM | OMS/ERP por referencia | `CustomerReference` | cliente CRM = tercero contable |
| orden y fulfillment | C | OMS | WMS/ERP/CRM | `OrderDemand`, resultados | escribir agregado desde integraciones |
| inventario/ubicación | C | WMS | OMS/ERP | `AvailabilityResult`, hechos físicos | saldo físico = saldo contable |
| caja/pago/documento | C | ERP | OMS/CRM | `PaymentResult`, refs fiscales | pago = pedido/entrega |
| carrier, banco, fiscal, identidad externa | E | adaptador/contexto | todos | contrato versionado | trasladar estados externos literalmente |

## Funciones del catálogo

| Rango | Clase dominante | Módulo propietario | Reutilización recomendada |
|---|---|---|---|
| ERP-001..008 | C con B/D/E | ERP | reutilizar infraestructura, no invariantes financieras |
| WMS-001..008 | C con B/D | WMS | reutilizar tareas/auditoría, no política de stock universal |
| OMS-001..008 | C con B/E | OMS | reutilizar orquestación/idempotencia, no ciclo lineal |
| CRM-001..008 | C con B/D/E | CRM | reutilizar actividades/consentimiento, no identidad contable |

## Candidatos a microapps

1. **Arqueo de caja:** compone ERP-001, ERP-002, ERP-003, ERP-004 y ERP-008; puede reutilizar A/B de IDs, auditoría, permisos y conciliación, pero ERP conserva posting.
2. **Inventario cíclico:** compone WMS-001, WMS-004, WMS-006 y WMS-008; usa contratos de ubicación/stock y no decide contabilidad ni pedidos.
3. **Gestor de pedidos:** compone OMS-001..008 y consume CRM-001/002/008, WMS-005/007/008 y ERP-003/005; no absorbe sus agregados.

## Reglas para evitar ciclos

- Un solo owner por agregado y por hecho confirmado.
- Contratos dirigidos; la respuesta contiene resultado, versión, correlación y error, no un ORM compartido.
- Eventos de integración son hechos publicados, no comandos implícitos.
- Los snapshots tienen fuente, fecha y versión; nunca se editan desde el consumidor.
- Si dos contextos necesitan decidir juntos, diseñar coordinación explícita o un nuevo proceso de aplicación; no fusionar los dominios automáticamente.

## Trazabilidad

La matriz se deriva de `docs/patterns/03-DOMAIN-SPECIFIC-RULES.md`, `04-REUSE-MATRIX.md`, `05-ARCHITECTURAL-IMPLICATIONS.md`, `docs/research/05-COMPARATIVE-ANALYSIS.md` y el catálogo funcional.
