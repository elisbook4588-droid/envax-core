# HOLAMIGO CORE — Resumen integrado de investigación y catálogo

## Alcance

Las Fases 1–3 recorren: investigación de ERP/WMS/OMS/CRM, estándares y patrones, y catálogo funcional empresarial. El resultado es un mapa para iniciar **diseño de arquitectura y modelado del núcleo**, no una arquitectura definitiva ni una implementación.

## Hallazgos principales

1. **ERP** posee caja, pagos, documentos, compras, conciliación y reversiones financieras. Orden, recepción, factura y pago son hechos distintos.
2. **WMS** posee ubicaciones, stock físico, movimientos, reservas operativas, conteos y tareas. Reserva/asignación no equivale a movimiento confirmado.
3. **OMS** coordina pedido, validación, promesa, fulfillment, entrega, cambios y devoluciones. Sus dimensiones de pago, preparación, entrega y retorno tienen ciclos independientes.
4. **CRM** posee relación comercial, cliente, contacto, lead, oportunidad, actividad y consentimiento. Cliente comercial no equivale automáticamente a tercero contable.
5. **Estándares** aportan taxonomías, vocabulario, identificación, trazabilidad, calidad, procesos o controles; no entregan el modelo de dominio de HOLAMIGO.
6. **Reutilización segura** está en IDs, correlación, idempotencia, auditoría, evidencia, permisos, versionado, contratos y read models. Las invariantes C quedan en su contexto.

## Modelo recomendado para continuar

```mermaid
flowchart TB
  A[Fundaciones A/B: IDs, auditoría, permisos, idempotencia] --> C[Contratos versionados]
  C --> ERP[ERP: hechos financieros]
  C --> WMS[WMS: hechos físicos]
  C --> OMS[OMS: coordinación de órdenes]
  C --> CRM[CRM: relación comercial]
  ERP --> R[Read models y reporting con freshness]
  WMS --> R
  OMS --> R
  CRM --> R
```

El ownership debe ser explícito: ERP no escribe stock, WMS no postea pagos, CRM no decide facturas y OMS no cambia agregados externos. Los hechos se comunican por contratos, referencias, snapshots y eventos; las excepciones se resuelven con estados y evidencia.

## Catálogo funcional

`docs/catalog/01-FUNCTIONAL-CATALOG.md` define 32 funciones iniciales (8 por sistema) con ID, owner, precondiciones, entradas, salidas, reglas, validaciones, estados, eventos, excepciones, permisos, auditoría, offline, reutilización y trazabilidad. No pretende sustituir el levantamiento de procesos reales: las hipótesis están marcadas y las preguntas se concentran en `08-OPEN-QUESTIONS.md`.

## Microapps demostradoras

- **Arqueo de caja:** prueba posting, conciliación, reversiones, auditoría y offline condicionado.
- **Inventario cíclico:** prueba snapshots, conteos, evidencia, conflictos y movimientos físicos.
- **Gestor de pedidos:** prueba composición OMS-WMS-CRM con ERP externo, estados pendientes e idempotencia.

Las tres microapps comparten capacidades técnicas y contratos, pero no comparten agregados ni reglas de negocio por nombre. Esto permite demostrar composición sin crear un dominio gigante.

## MVP recomendado

P0: fundaciones técnicas/operativas, arqueo de caja e inventario cíclico. P1: captura/validación/promesa/liberación de pedidos, preparación y entrega, identidad comercial. P2: finanzas ampliadas, CRM pipeline, devoluciones complejas y capacidades dependientes de jurisdicción.

La prioridad se fundamenta en evidencia, valor de composición, dependencia y riesgo; no en contar cuántas veces aparece una función en un producto comercial.

## Riesgos

- Diseñar con un `Customer`, `Product`, `Movement` u `Order.status` universal.
- Confundir capacidades de ERPNext/Dynamics/Oracle/SAP con estándares.
- Diseñar offline como “última escritura gana” o confirmar hechos sin autoridad.
- Integrar compartiendo tablas y generando dependencia circular.
- Fijar impuestos, facturación electrónica, retenciones o contabilidad sin jurisdicción y casos reales.
- Tratar auditoría técnica como evidencia legal suficiente.

## Recomendaciones para la siguiente fase

1. Cerrar primero Q-001..Q-008: jurisdicción, posting, maestros, offline, roles, identidad, reserva y cambios durante fulfillment.
2. Seleccionar 1 escenario feliz y 3 excepcionales para cada microapp.
3. Definir contratos con `CorrelationId`, `IdempotencyKey`, `Version`, origen, timestamp, error tipado y freshness.
4. Producir un mapa de bounded contexts y decisiones de ownership antes de definir tablas o endpoints.
5. Elegir arquitectura solo después de evaluar equipo, despliegue, conectividad, volumen, soporte y contratos.

## Referencias documentales

La trazabilidad primaria está en `docs/research/01-ERP.md` a `06-SOURCES.md`; los patrones y límites están en `docs/patterns/01-STANDARDS.md` a `06-RESEARCH-GAPS.md`. El catálogo, mapa, modelo, diccionario, matriz, composiciones, prioridades y preguntas de esta Fase 3 están en `docs/catalog/`.
