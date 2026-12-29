# Integración frontend — conteo cíclico Warehouse

## Contrato utilizado

La pantalla `resources/js/components/cycle-count-demo.tsx` consulta:

- `GET /api/v1/warehouse/products/{sku}` para resolver el producto dentro del
  contexto autenticado.
- `GET /api/v1/warehouse/products/{product}/balance?location={location}` para
  obtener el saldo esperado desde el servidor.
- `POST /api/v1/warehouse/counts` con `Idempotency-Key` y el `device_id`
  persistido en `localStorage`.

El body del POST contiene únicamente `device_id` y `lines`. Cada línea contiene
`product_id`, `location` y `counted_quantity`. Organización, sede, operador,
saldo esperado y diferencia permanecen bajo control del backend.

## Bandeja de revisión

`GET /api/v1/warehouse/counts/pending` requiere sesión verificada, membresía en
la organización y sede activa del usuario, y el permiso mínimo
`warehouse.counts.view`. No acepta `organization_id` ni `site_id` en query o
body; esos valores se derivan del contexto autenticado. Si el cliente intenta
enviarlos, la API responde `422`/`403` según el punto de rechazo y nunca cambia
el alcance de la consulta.

La respuesta no expone organización, sede ni creador. El resumen seguro tiene
esta forma:

```json
{
  "success": true,
  "counts": [{
    "id": 42,
    "status": "pending_review",
    "created_at": "2026-11-04T15:00:00.000000Z",
    "lines": [{
      "product_id": 10,
      "sku": "TAL-13-PRO",
      "name": "Taladro percutor 13 mm",
      "uom": "UN",
      "location": "A-04",
      "expected": 18,
      "system_quantity": 18,
      "observed": 16,
      "counted_quantity": 16,
      "difference": -2
    }]
  }]
}
```

La UI aplana las líneas con diferencia para mostrar la bandeja, pero conserva
el `countId` real para ejecutar acciones. `POST
/api/v1/warehouse/counts/{count}/recount` y `POST
/api/v1/warehouse/counts/{count}/approve` envían un `Idempotency-Key` UUID,
actualizan el estado únicamente después de una respuesta exitosa y muestran
`movement_ids` cuando se aprueba. Un error `401`, `403`, `409` o de red queda
visible y no se mezcla con datos DEMO.

## Estados visibles

- `loading`: búsqueda y guardado muestran indicador de actividad.
- `success`: el conteo aparece como confirmado por Warehouse y pendiente de
  revisión.
- `401`: se informa que la sesión no está autenticada.
- `403`: se informa que falta contexto, membresía o permiso.
- `409`: se informa conflicto de idempotencia.
- Error de red: se conserva el error y se ofrece un botón explícito para
  continuar en DEMO; no se convierte silenciosamente en una operación local.

## Límites actuales

- Se necesita una cuenta autenticada y verificada, con organización y sede
  activa, membresía válida y `warehouse.counts.create`.
- El SKU debe existir y la ubicación debe ser válida para el contexto del
  usuario.
- `Marcar excepción` sigue siendo local porque todavía no se ha definido un
  endpoint separado para registrar esa decisión.
- La bandeja de revisión usa el API real. El botón `Continuar en DEMO` es la
  única forma de cargar datos locales tras un error de API.
- La bandeja de conteos recientes sigue siendo estado de pantalla y se pierde
  al cerrar la demo.
- Existe una outbox offline mínima y explícita para observaciones reales. Sólo
  se puede usar después de haber confirmado producto y saldo desde Warehouse y
  únicamente cuando el `POST` falla por red (`status = 0`). El registro se
  guarda en `localStorage` bajo `holamigo.warehouse.cycle-count-outbox` con
  `version: 1` y conserva `local_id`, `device_id`, `idempotency_key`,
  `product_id`, `sku`, `location`, `counted_quantity`,
  `observed_server_quantity`, `captured_at` y `status` (`pending`, `synced` o
  `failed`); los fallos también conservan `error_message`.
- La sincronización requiere una acción explícita de **Sincronizar pendientes**.
  Por cada elemento `pending` se reenvían al endpoint real solamente
  `device_id`, `product_id`, `location` y `counted_quantity`, usando la misma
  `Idempotency-Key`. La clave no se regenera ni se duplica localmente; el
  backend sigue siendo autoridad y puede devolver `401`, `403`, `409` u otro
  rechazo. Cada resultado queda visible por ítem y los `failed` no se eliminan
  ni se convierten silenciosamente en éxito.
- La outbox no calcula ni modifica `stock_balances`, no confirma diferencias y
  no reemplaza la revisión del servidor. No hay service worker, background
  sync, reintento automático ni sincronización genérica. Una observación
  offline puede quedar obsoleta si el saldo cambia antes de sincronizar.
- La outbox real está separada del modo DEMO: ningún producto, saldo o registro
  DEMO se persiste en ella. La acción **Continuar en DEMO** no crea elementos
  offline.
- No se implementaron tests frontend porque el proyecto no tiene infraestructura
  existente de pruebas para React; el contrato queda cubierto por los tests de
  feature PHP existentes, pendientes de ejecución en un entorno con PHP.

## Decisión

La UI no envía `organization_id`, `site_id`, `created_by` ni `system_quantity`.
Esto evita que una pantalla o dispositivo pueda declarar su propio alcance o
alterar la evidencia del saldo esperado.
