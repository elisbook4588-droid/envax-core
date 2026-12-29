# Integración frontend — Caja / arqueo mínimo

## Alcance

La primera vertical de Caja implementada en `core-concept-test` prueba apertura de sesión, movimientos, conteo de cierre, aprobación y reversión enlazada. No representa contabilidad general, conciliación bancaria ni pagos productivos.

## Contratos utilizados

| Operación | Método | Endpoint | Autoridad |
|---|---|---|---|
| Listar turnos | GET | `/api/v1/cash/sessions` | Cashier (`cash.sessions.view`) |
| Consultar sesión abierta de la sede | GET | `/api/v1/cash/sessions/current` | Cashier (`cash.sessions.view`) |
| Consultar turno, movimientos, arqueos y relevos | GET | `/api/v1/cash/sessions/{session}` | Cashier (`cash.sessions.view`) |
| Abrir sesión | POST | `/api/v1/cash/sessions/open` | Cashier |
| Registrar relevo y cambiar responsable | POST | `/api/v1/cash/sessions/{session}/handoff` | Cajero responsable; diferencia requiere supervisor |
| Registrar movimiento | POST | `/api/v1/cash/sessions/{session}/movements` | Cashier |
| Revertir movimiento | POST | `/api/v1/cash/movements/{movement}/reverse` | Cashier |
| Registrar arqueo | POST | `/api/v1/cash/sessions/{session}/count` | Cashier |
| Aprobar arqueo | POST | `/api/v1/cash/counts/{count}/approve` | Cashier + permiso de aprobación si hay diferencia |
| Solicitar gasto con soporte privado | POST | `/api/v1/cash/sessions/{session}/expenses` | Cashier (`cash.expenses.create`) |
| Aprobar gasto | POST | `/api/v1/cash/expenses/{expense}/approve` | Supervisor distinto al solicitante |
| Descargar soporte del gasto | GET | `/api/v1/cash/expenses/{expense}/support` | Cashier (`cash.sessions.view`) |

Todas las operaciones mutantes requieren `Idempotency-Key`. Organización, sede y actor se derivan del usuario autenticado; el frontend no puede elegirlos.

La consulta de sesión actual no muta estado y devuelve `session: null` cuando la
sede no tiene una caja abierta. Si existe una sesión, entrega su identificador,
estado, valores de apertura/esperado, moneda, responsable y hora de apertura. Requiere el permiso
separado `cash.sessions.view` y también deriva la sede del usuario autenticado.

El arqueo acepta el total manual existente o un desglose de denominaciones.
Para denominaciones, el backend permite las series configuradas para COP y USD,
calcula el total y compara cualquier total declarado antes de crear el conteo.
La sesión queda `pending_review`; una diferencia distinta de cero solo se puede
aprobar con `cash.counts.approve`. Ese estado bloquea una nueva apertura en la sede.

El relevo conserva un conteo por denominaciones, exige que el usuario actual sea
responsable del turno y solo admite receptores con permisos de Caja en la misma
organización y sede. Una diferencia también exige aprobación de supervisor. El
turno permanece abierto y cambia su responsable dentro de la misma transacción.

Los gastos quedan pendientes hasta que otro usuario los apruebe. El comprobante
PDF/PNG/JPG se guarda en el disco privado local y solo se sirve mediante el
endpoint autorizado; nunca se publica bajo `public/storage`.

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

- La interfaz recupera la sesión de sede al abrir el panel y muestra error cuando la API devuelve 401, 403, 404, 409 o 422; no inventa un saldo local.
- No existe modo offline para Caja en esta primera vertical: una operación financiera no se confirma sin servidor.
- La aprobación de una diferencia distinta de cero exige un permiso separado (`cash.counts.approve`).
- El endpoint de movimientos manuales del cliente registra ingresos. Los egresos pasan por la solicitud de gasto y la aprobación independiente.
- La pantalla no pretende sustituir un POS ni una interfaz contable.

## Evidencia

- Pruebas: `tests/Feature/Cash/CashSessionTest.php`.
- Caso de uso y persistencia: `app/Domains/Cashier/Application/` e `Infrastructure/`.
- Pantalla: `resources/js/components/cash-session-demo.tsx`.

Cada mutación relevante deja un `audit_logs` append-only: `cash.session.opened`, `cash.movement.registered`, `cash.movement.reversed`, `cash.count.registered` y `cash.count.approved`.
