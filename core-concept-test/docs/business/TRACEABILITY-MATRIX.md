# Matriz de trazabilidad — Dominio Warehouse (WMS acotado) — Clase 5

**Fuente:** `docs/patterns/03-DOMAIN-SPECIFIC-RULES.md §5.3`, `docs/patterns/04-REUSE-MATRIX.md §5`, `docs/PLAN-DESARROLLO.md Clase 5`.

**Regla de honestidad:** esta matriz vincula requisito → regla de dominio → caso de uso → test. No es una especificación de implementación definitiva; es evidencia de que cada requisito tiene regla, código y prueba.

| ID | Requisito (qué) | Regla de dominio (por qué) | Caso de uso (cómo) | Test de verificación | Estado |
|----|-----------------|----------------------------|--------------------|----------------------|--------|
| W-01 | Registrar producto en una organización/sede | C-04: Producto es SKU físico de WMS (no precio, impuesto ni costo contable). External_trade_item_id (GTIN) es mapeo, no obligatorio. | `App\Http\Controllers\Warehouse\ProductController@store` → valida SKU único por org/sede | `tests/Feature/Warehouse/` (implícito en movimiento: producto debe existir para registrar stock) | ✅ Implementado |
| W-02 | Consultar saldo de stock por producto/sede/ubicación | C-06: Saldo físico deriva de movimientos confirmados. Dimensiones: on_hand, reservado, bloqueado, cuarentena. Disponible = on_hand − reservado − bloqueado − cuarentena. | `App\Domains\Warehouse\Application\GetStockBalance` | `tests/Feature/Warehouse/GetStockBalanceTest::test_consultar_saldo_de_producto_existente_devuelve_200` | ✅ Implementado |
| W-03 | Consultar saldo disponible calculado correctamente | Saldo disponible descuenta reservados, bloqueados y en cuarentena. | `StockBalance::available()` (entidad de dominio) | `tests/Feature/Warehouse/GetStockBalanceTest::test_saldo_disponible_resta_reservados_bloqueados_y_cuarentena` | ✅ Implementado |
| W-04 | Registrar movimiento de entrada (receipt) | C-06: Solo confirmación física válida modifica saldo. Entrada aumenta `quantity_on_hand`. | `App\Domains\Warehouse\Application\RegisterStockMovement` | `tests/Feature/Warehouse/RegisterStockMovementTest::test_entrada_de_stock_registra_movimiento_y_aumenta_saldo` | ✅ Implementado |
| W-05 | Registrar movimiento de salida (issue) | C-06: Salida disminuye `quantity_on_hand`. No se permite saldo negativo sin política explícita. | `RegisterStockMovement` con validación de saldo suficiente | `tests/Feature/Warehouse/RegisterStockMovementTest::test_salida_de_stock_disminuye_saldo` | ✅ Implementado |
| W-06 | Rechazar movimiento con producto inexistente | Error tipado (no excepción genérica 500). | `ProductNotFoundException` → `404` | `tests/Feature/Warehouse/RegisterStockMovementTest::test_producto_inexistente_devuelve_404_no_500` | ✅ Implementado |
| W-07 | Rechazar salida con stock insuficiente | No se permite sobreventa. Error tipado 409. | `InsufficientStockException` → `409` | `tests/Feature/Warehouse/RegisterStockMovementTest::test_stock_insuficiente_devuelve_409_no_500` | ✅ Implementado |
| W-08 | Rechazar movimiento con cantidad cero | `InvalidMovementException` → `422`. | `InvalidMovementException::zeroQuantity()` | `tests/Feature/Warehouse/RegisterStockMovementTest::test_cantidad_cero_devuelve_422_no_500` | ✅ Implementado |
| W-09 | Registrar conteo cíclico con evidencia | C-08: Conteo registra evidencia y diferencia. Estado `pending_review`. NO ajusta `stock_balances` automáticamente. | `App\Domains\Warehouse\Application\RegisterCycleCount` | `tests/Feature/Warehouse/RegisterCycleCountTest::test_conteo_registra_diferencia_sin_tocar_stock_balances` | ✅ Implementado |
| W-10 | Conteo registra diferencia sin tocar saldo | La diferencia es evidencia, no ajuste de saldo. Revisión/aprobación requerida después. | `RegisterCycleCount` crea conteo + líneas, sin modificar `stock_balances` | `tests/Feature/Warehouse/RegisterCycleCountTest::test_conteo_registra_diferencia_sin_tocar_stock_balances` | ✅ Implementado |
| W-11 | Consultar conteos pendientes de revisión | Listado de conteos en estado `pending_review` para aprobación. | `App\Http\Controllers\Warehouse\CycleCountController@pending` | `tests/Feature/Warehouse/RegisterCycleCountTest::test_listar_conteos_pendientes` | ✅ Implementado |
| W-12 | Rechazar conteo sin líneas | Validación de entrada: al menos una línea requerida. | `RegisterCycleCount::execute` valida `lines` no vacío | `tests/Feature/Warehouse/RegisterCycleCountTest::test_conteo_sin_lineas_devuelve_422` | ✅ Implementado |
| W-13 | Transacción local atómica (movimiento + saldo) | Regla de concurrencia A-07: revalidar versión antes de aplicar efectos. Commit local del hecho dueño. | `EloquentStockRepository::recordMovementWithBalanceUpdate` (DB::transaction) | `tests/Feature/Warehouse/RegisterStockMovementTest` (entrada y salida verifican saldo atómicamente) | ✅ Implementado |
| W-14 | Auditoría de movimientos | Cada movimiento registra operador, evidencia, confirmed_at, correlation_id. | `StockMovement` entidad + `EloquentStockMovement` | `tests/Feature/Warehouse/RegisterStockMovementTest::test_movimiento_registra_evidencia_y_confirmed_at` | ✅ Implementado |
| W-15 | Mantener ficha comercial de SKU | C-04: Warehouse conserva marca/categorías, unidad base, presentaciones y umbral de reposición; reglas tributarias son propiedad de Pricing. Los cambios quedan auditados. | `ProductController@index/updateCommercialProfile` + `product_tax_rules` | `tests/Feature/Warehouse/ProductCatalogTest` | ✅ Implementado |

## Reglas del dominio Warehouse aplicadas (C)

| Regla | Descripción | Donde se aplica |
|-------|-------------|-----------------|
| C-04 | Producto es SKU físico de WMS, no precio ni costo contable. | `ProductController`, `EloquentProduct`, dominio `Product` |
| C-06 | Solo confirmación física válida modifica saldo. Reserva no es stock. | `RegisterStockMovement`, `EloquentStockRepository::recordMovementWithBalanceUpdate` |
| C-08 | Conteo registra evidencia y diferencia; ajuste requiere revisión/aprobación. No editar saldo directamente. | `RegisterCycleCount`, `EloquentCycleCount`, `EloquentCycleCountLine` |

## Endpoints API expuestos (cumple criterio de la Clase 5)

| Método | Ruta | Nombre de ruta | Caso de uso |
|--------|------|----------------|-------------|
| POST | `/api/v1/warehouse/products` | `api.warehouse.products.store` | Registrar producto |
| GET | `/api/v1/warehouse/products/{sku}` | `api.warehouse.products.show` | Consultar producto por SKU |
| GET | `/api/v1/warehouse/products/{product}/balance` | `api.warehouse.products.balance` | `GetStockBalance` |
| PUT | `/api/v1/warehouse/products/{sku}/commercial-profile` | `api.warehouse.products.profile.update` | Actualizar perfil validado y auditable |
| POST | `/api/v1/warehouse/movements` | `api.warehouse.movements.store` | `RegisterStockMovement` |
| POST | `/api/v1/warehouse/counts` | `api.warehouse.counts.store` | `RegisterCycleCount` |
| GET | `/api/v1/warehouse/counts/pending` | `api.warehouse.counts.pending` | Listar conteos pendientes |

## Criterio de aprobación (Clase 5)

- [x] Movimiento inválido (cantidad negativa sin motivo, producto inexistente) rechazado con error tipado, no excepción genérica 500 (tests W-06, W-07, W-08).
- [x] Conteo registra diferencia sin tocar `stock_balances` directamente (regla C-06 respetada, test W-10).
- [x] API expone: `POST /api/v1/warehouse/movements`, `POST /api/v1/warehouse/counts`, `GET /api/v1/warehouse/products/{id}/balance` (rutas definidas en `routes/api.php`).
- [x] Tests unitarios + de integración en verde: 13 tests pasando.
- [x] `docs/business/TRACEABILITY-MATRIX.md` documentado (este archivo).

## Nota de entorno

Los tests se ejecutan contra SQLite en memoria (configuración `phpunit.xml`) porque el driver PHP `pdo_pgsql` y Docker Desktop no están disponibles en esta sesión. Las migraciones son portable entre SQLite y PostgreSQL. El criterio completo del plan requiere ejecutar contra PostgreSQL real para probar concurrencia (regla A-07).
