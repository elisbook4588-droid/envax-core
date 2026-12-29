# Integración frontend — Caja / arqueo mínimo

## Alcance

La primera vertical de Caja implementada en `core-concept-test` prueba apertura de sesión, movimientos, conteo de cierre, aprobación y reversión enlazada. No representa contabilidad general, conciliación bancaria ni pagos productivos.

## Contratos utilizados

| Operación | Método | Endpoint | Autoridad |
|---|---|---|---|
| Abrir sesión | POST | `/api/v1/cash/sessions/open` | Cashier |
| Registrar movimiento | POST | `/api/v1/cash/sessions/{session}/movements` | Cashier |
| Revertir movimiento | POST | `/api/v1/cash/movements/{movement}/reverse` | Cashier |
| Registrar arqueo | POST | `/api/v1/cash/sessions/{session}/count` | Cashier |
| Aprobar arqueo | POST | `/api/v1/cash/counts/{count}/approve` | Cashier + permiso de aprobación si hay diferencia |

Todas las operaciones mutantes requieren `Idempotency-Key`. Organización, sede y actor se derivan del usuario autenticado; el frontend no puede elegirlos.

## Estados

```mermaid
stateDiagram-v2
    [*] --> open: abrir sesión
    open --> pending_review: registrar arqueo
    pending_review --> closed: aprobar arqueo
    closed --> [*]
```

Los movimientos confirmados actualizan `expected_amount`. Una reversión genera un movimiento compensatorio enlazado mediante `reference_type=cash_movement_reversal` y no edita el registro original.

## Límites explícitos

- La interfaz muestra error cuando la API devuelve 401, 403, 404, 409 o 422; no inventa un saldo local.
- No existe modo offline para Caja en esta primera vertical: una operación financiera no se confirma sin servidor.
- La aprobación de una diferencia distinta de cero exige un permiso separado (`cash.counts.approve`).
- La pantalla no pretende sustituir un POS ni una interfaz contable.

## Evidencia

- Pruebas: `tests/Feature/Cash/CashSessionTest.php`.
- Caso de uso y persistencia: `app/Domains/Cashier/Application/` e `Infrastructure/`.
- Pantalla: `resources/js/components/cash-session-demo.tsx`.

Cada mutación relevante deja un `audit_logs` append-only: `cash.session.opened`, `cash.movement.registered`, `cash.movement.reversed`, `cash.count.registered` y `cash.count.approved`.
