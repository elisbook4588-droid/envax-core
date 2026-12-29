# Integración frontend — Orders básico

La pantalla `order-manager-demo.tsx` prueba el flujo mínimo de composición sin convertir los dominios en un modelo común:

1. Captura un pedido con una referencia de cliente y una referencia de producto.
2. Confirma el pedido mediante la máquina de estados de Orders.
3. Solicita liberación; Orders consulta disponibilidad de Warehouse antes de pasar a `in_preparation`.
4. Si el pedido exige pago, espera un `PaymentResult` autorizado antes de liberar.

La UI recibe un número de cliente y un SKU, consulta los contratos de lectura propietarios de CRM y Warehouse, y recién después envía las referencias (`customer_id`, `product_id`) al contrato Orders. Los datos maestros siguen siendo propiedad de CRM y Warehouse.

```mermaid
sequenceDiagram
    participant UI as Frontend Orders
    participant OMS as Orders
    participant CRM as Customer reference
    participant WMS as Warehouse availability
    UI->>OMS: POST capture(customer_id, lines)
    OMS->>CRM: validate reference (local contract)
    OMS->>WMS: validate product reference
    OMS-->>UI: draft
    UI->>OMS: confirm
    UI->>OMS: release
    OMS->>WMS: query availability
    WMS-->>OMS: available / insufficient
    OMS-->>UI: in_preparation / 409
```

`release` no reserva ni descuenta inventario todavía. El resultado de pago opcional ya tiene contrato (`authorized`/`rejected`) y referencia externa, pero no representa todavía un gateway productivo ni contabilidad general. La reserva WMS requiere un contrato posterior.

Las capturas y transiciones dejan auditoría en Core (`orders.order.captured`, `orders.order.confirm`, `orders.order.release` y las operaciones equivalentes futuras).
