# HOLAMIGO CORE — Priorización funcional y MVP

## Método

La prioridad combina: reutilización futura (R), complejidad (C), valor para microapps (V), dependencias (D), riesgo técnico (T) y evidencia (E). Escala 1–5; se prioriza alto valor/evidencia y bajo acoplamiento, no la mera frecuencia nominal.

`Score orientativo = 2R + 2V + E - C - D - T`. No es una decisión irreversible; debe recalibrarse con procesos reales.

## Tramos

| Tramo | Capacidad | Funciones | Justificación | Riesgo/pending |
|---|---|---|---|---|
| P0 | Fundaciones de hechos | IDs, correlación, idempotencia, auditoría, permisos, evidencia, versiones | todas las microapps dependen; clase A/B | definir seguridad, retención y ownership |
| P0 | Arqueo de caja mínimo | ERP-001, ERP-002, ERP-004, ERP-008 | microapp independiente, alto valor operativo, límites claros | autoridad financiera, cierres y tolerancias |
| P0 | Conteo cíclico mínimo | WMS-001, WMS-004, WMS-006, WMS-008 | caso offline demostrable y hecho físico acotado | política de congelamiento y aprobación |
| P1 | Pedido básico | OMS-001, OMS-002, OMS-003, OMS-004 | conecta CRM/WMS sin absorberlos | precio, pago y disponibilidad externos |
| P1 | Preparación y entrega | WMS-005, WMS-007, OMS-005, OMS-007 | valor de flujo order-to-delivery | carrier, SLA y excepciones |
| P1 | Identidad comercial | CRM-001, CRM-002, CRM-008 | contrato necesario para pedidos | deduplicación, privacidad, tercero contable |
| P2 | Finanzas ampliadas | ERP-003, ERP-005, ERP-006, ERP-007 | requiere jurisdicción, impuestos y contabilidad | DIAN, proveedor bancario y aprobación |
| P2 | CRM pipeline | CRM-003..007 | valor comercial, pero menor dependencia del núcleo operativo | proceso de ventas real y métricas |
| P2 | Devoluciones | OMS-006, WMS-002/008, ERP-005/008 | transversal y compleja | retorno físico, nota crédito y reemplazo separados |

## MVP justificable

El MVP no es “todo ERP/WMS/OMS/CRM”. Es un núcleo de capacidades probadas por tres microapps:

1. **Auditoría/identidad técnica:** `ContextId`, IDs, correlación, idempotencia, versiones, permisos y bitácora.
2. **Arqueo:** abrir/cerrar, capturar movimientos, calcular diferencia, proponer conciliación y revertir con autorización.
3. **Conteo:** definir ubicación, obtener snapshot, capturar conteo offline, detectar diferencia, aprobar/recontar y emitir movimiento WMS.
4. **Pedido:** capturar/validar, solicitar disponibilidad, liberar demanda y representar `PENDING/CONFIRMED/EXCEPTION`.
5. **Contratos:** cliente, demanda, disponibilidad, resultado de pago, envío y excepción.

Quedan fuera del MVP: contabilidad general completa, nómina, MRP, promociones complejas, forecasting, CRM analítico, omnicanal completo, fiscalidad definitiva, optimización de rutas y automatización de devoluciones.

## Dependencias y evidencia

- Alta evidencia: ciclos de caja, recepción, inventario, conteo, pedidos, entregas y CRM básico en Fase 1.
- Evidencia insuficiente para decidir: país/jurisdicción, impuestos, numeración fiscal, ownership de maestros, SLA, roles reales, offline objetivo y contratos de terceros.
- Complejidad no visible: conciliación, reversión fiscal, conflictos offline y cambios parciales de orden.

## Criterio de avance

No avanzar una capacidad P0/P1 a diseño detallado hasta que tenga owner, invariantes, contrato, escenarios felices y excepcionales, evidencia documental y decisión sobre offline. Ver `08-OPEN-QUESTIONS.md`.
