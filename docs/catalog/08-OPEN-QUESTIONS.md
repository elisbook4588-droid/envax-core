# HOLAMIGO CORE — Preguntas abiertas y decisiones pendientes

Estas preguntas son bloqueadores de diseño, no huecos que deban rellenarse con suposiciones. Cada una necesita evidencia o una decisión explícita.

| ID | Prioridad | Pregunta | Impacto | Evidencia para cerrar | Owner sugerido |
|---|---|---|---|---|---|
| Q-001 | P0 | ¿Cuál es la jurisdicción legal y fiscal inicial? | impuestos, documentos, retención | entidad legal, asesoría y normativa aplicable | negocio/fiscal |
| Q-002 | P0 | ¿Qué documento y evento constituyen posting financiero? | ERP, reversión, conciliación | plan contable y ejemplos reales | finanzas |
| Q-003 | P0 | ¿Quién posee producto, SKU, UOM, precio y tercero? | evita maestros duplicados | fuentes actuales y autoridad de cada campo | arquitectura/datos |
| Q-004 | P0 | ¿Qué debe operar offline y cuánto tiempo? | conflictos, seguridad, UX futura | dispositivos, conectividad y SLA | operación |
| Q-005 | P0 | ¿Qué roles y segregación de funciones existen? | permisos y aprobaciones | matriz de roles real y montos | seguridad/negocio |
| Q-006 | P0 | ¿Qué identidad CRM puede convertirse en tercero contable? | pedidos, pagos, privacidad | reglas de matching y sistemas maestros | comercial/finanzas |
| Q-007 | P0 | ¿Cuál es la unidad de reserva: línea, lote, ubicación o envío? | OMS/WMS y promesa | escenarios de stock y cancelación | operaciones |
| Q-008 | P0 | ¿Cómo se resuelven cambios durante picking/entrega? | cancelación, parcialidad | casos reales y política de corte | OMS/WMS |
| Q-009 | P1 | ¿Se requiere facturación electrónica DIAN en MVP? | integración y fiscalidad | alcance contractual y ambiente DIAN | fiscal/arquitectura |
| Q-010 | P1 | ¿Qué bancos, carriers, canales y proveedores se integran? | contratos E | catálogos API, límites y sandbox | integración |
| Q-011 | P1 | ¿Qué evidencia se retiene para caja, inventario, entrega y consentimiento? | auditoría/privacidad | política de retención y auditoría | legal/seguridad |
| Q-012 | P1 | ¿Se permite saldo negativo, recepción sin orden o ajuste sin doble conteo? | invariantes C/D | políticas aprobadas y excepciones | operaciones |
| Q-013 | P1 | ¿Qué estrategia de lotes, series, FIFO/FEFO y cuarentena aplica? | WMS | catálogo y reglas por producto | almacén |
| Q-014 | P1 | ¿Qué estados ve el cliente cuando una dependencia está pendiente? | contrato de verdad | ejemplos de canal y SLA | producto/OMS |
| Q-015 | P1 | ¿Qué métricas definen éxito del MVP? | priorización y observabilidad | baseline, objetivos y fuentes | dirección |
| Q-016 | P2 | ¿Qué proceso comercial y etapas de oportunidad son reales? | CRM | pipeline actual y motivos de pérdida | ventas |
| Q-017 | P2 | ¿Qué cardinalidad cliente-contacto-cuenta aplica? | CRM y privacidad | modelo maestro y casos | comercial |
| Q-018 | P2 | ¿Qué contratos de versión y compatibilidad se exigirán? | API/eventos | consumidores y ciclo de releases | arquitectura |
| Q-019 | P2 | ¿Se necesita contabilidad general, activos, compras avanzadas o solo operación? | alcance ERP | procesos y reportes obligatorios | finanzas |
| Q-020 | P2 | ¿Cómo se archivarán o eliminarán datos personales? | CRM | política legal y clasificación | legal/seguridad |

## Decisiones que no deben adelantarse

- No decidir microservicios frente a monolito modular antes de conocer límites, equipo, operación y contratos.
- No convertir `Customer`, `Product`, `Movement` u `Order.status` en modelos universales.
- No fijar la versión de un estándar de trazabilidad sin resolver la divergencia documentada en Fase 2 y el uso concreto.
- No afirmar que una captura offline es una operación confirmada.
