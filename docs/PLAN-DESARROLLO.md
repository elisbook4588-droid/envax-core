# Holamigo Core — Plan de desarrollo (desde Paso 7)

**Corte:** 2026-11-03. **Punto de partida:** Fases 1 y 2 completas (`docs/research/`, `docs/patterns/`). Este documento no repite esa investigación; la convierte en un plan de construcción ejecutable en PowerShell, clase por clase.

## 0. Antes de escribir una línea de código: una corrección de alcance

Tu investigación (Fase 1 y 2) se hizo sobre **ERP, WMS, OMS y CRM**. La conversación original de planeación (20 prompts) hablaba de **IMS, OMS, CRM y FRM/Caja**. No son el mismo recorte:

| Nombre en la idea original | Nombre real investigado | Diferencia |
|---|---|---|
| IMS (Inventory Mgmt) | WMS (Warehouse Mgmt) | `04-REUSE-MATRIX.md` ya distingue "reserva" de "stock confirmado"; WMS es el nombre correcto del contexto físico que investigaste. |
| OMS | OMS | Coincide. |
| CRM | CRM | Coincide. |
| FRM/Caja | ERP (orden, recepción, factura, pago, caja, conciliación) | Tu investigación de ERP es más amplia que solo caja; el plan abajo **recorta ERP a Caja/Pagos/Obligaciones (C-10, C-09)** para la v1, igual que la idea original, pero dejando dicho por qué no es "todo ERP".

**Decisión de alcance v1 (recomendada, ajústala si no estás de acuerdo):**

1. **WMS acotado:** productos, existencias, movimientos, conteo cíclico, diferencias (sin ajuste automático).
2. **OMS acotado:** pedido, línea, estados básicos, cancelación según etapa.
3. **CRM acotado:** cliente, contacto, historial comercial básico, vínculo con pedidos.
4. **ERP acotado a Caja:** apertura/cierre de sesión, ingresos, gastos, arqueo, diferencia (sin contabilidad completa, sin DIAN, sin banco).

Esto es compatible con `04-REUSE-MATRIX.md §9` (candidatos a microapp) y con `05-ARCHITECTURAL-IMPLICACIONES.md §11.1` (criterios ya adoptables). Todo lo demás —GS1, DIAN, banco, IFRS— queda **fuera de v1** y marcado como integración externa futura (Matriz E).

---

## 1. Cómo está organizado este plan

Cada paso es una "clase": un objetivo de aprendizaje, comandos reales de PowerShell, y un criterio de aprobación verificable (no "se ve bien", sino "el comando X devuelve Y"). Nunca se avanza al siguiente paso sin cumplir el criterio del anterior.

El plan sigue el proceso estándar de ingeniería de software aplicado a este proyecto: **entorno → estructura → contratos de datos → núcleo (auth/usuarios/permisos/auditoría) → un dominio completo de punta a punta → repetir por dominio → integración entre dominios → configuración modular → offline → piloto → pruebas integrales → evaluación → documentación → release**.

```
Clase  Fase de ingeniería           Resultado verificable
 1     Auditoría y entorno          Versiones confirmadas, Docker vivo
 2     Estructura del proyecto      Laravel instalado, módulos vacíos compilando
 3     Contratos y modelo de datos  Migraciones + DTOs para los 4 dominios
 4     Núcleo (auth/permisos/audit) Login, roles, aislamiento por organización probados
 5     Dominio 1 — WMS              CRUD + reglas + API + tests de WMS pasando
 6     Dominio 2 — OMS              Pedido completo, reutiliza núcleo, no reutiliza WMS mal
 7     Dominio 3 — CRM              Cliente/contacto, vínculo con OMS
 8     Dominio 4 — Caja (ERP acot.) Apertura/cierre, arqueo, diferencias
 9     Integración entre dominios   Caso cruzado (pedido→despacho→caja) sin acoplar agregados
10     Configuración modular        Una microapp usa 1 dominio, otra usa 4
11     Offline y sincronización     Conteo cíclico offline con outbox + idempotencia
12     Microapp piloto              COMERCIAL-LITE funcionando end-to-end
13     Pruebas integrales           Seguridad, concurrencia, rendimiento con evidencia
14     Evaluación arquitectónica    GO / REVISE / NO-GO justificado
15     Documentación y versionado   README, ADRs, guía "cómo agregar un dominio"
16     Release experimental         docker compose up reproducible, informe final
```

(16 clases reales; cuento 18 si separas 5 y 6 en diseño+implementación, pero lo importante es el orden, no el número.)

---

## Clase 1 — Verificación de entorno (continuación de tu diagnóstico)

**Objetivo:** confirmar versiones exactas antes de instalar nada, porque Laravel 13 exige PHP ≥ 8.3.

```powershell
php -v
composer --version
docker --version
docker compose version
docker info --format 'Servidor: {{.ServerVersion}}'
wsl --status
```

**Criterio de aprobación:**
- [ ] PHP reporta 8.3 o superior (si no, decides: actualizar PHP local o usar Laravel Sail/Docker para no tocar el PHP de Windows).
- [ ] `docker info` responde sin error de conexión (si falla, Docker Desktop no está corriendo).
- [ ] Decisión tomada y escrita en `docs/DECISIONS.md`: ¿PHP nativo en Windows, o todo dentro de Docker/Sail? (Recomendado: todo en Docker, para que el entorno sea reproducible y no dependa de tu máquina.)

---

## Clase 2 — Estructura del proyecto (monolito modular)

**Objetivo:** tener Laravel instalado con una estructura de carpetas que **ya refleje los límites de dominio** de `05-ARCHITECTURAL-IMPLICACIONES.md §5` (monolito modular, no CRUD por menú).

```powershell
# Dentro de D:\core\core-comercial, si aún no existe app Laravel:
composer create-project laravel/laravel backend "13.*"
cd backend
```

Estructura de módulos a crear (carpetas, no código todavía):

```
backend/app/Domains/
  Core/          (identidad, usuarios, permisos, auditoría — Clase 4)
  Warehouse/     (WMS acotado — Clase 5)
  Orders/        (OMS acotado — Clase 6)
  Crm/           (CRM acotado — Clase 7)
  Cashier/       (Caja/ERP acotado — Clase 8)
```

Cada `Domains/<X>/` tendrá internamente: `Domain/` (entidades, invariantes, sin Eloquent), `Application/` (casos de uso), `Infrastructure/` (Eloquent, repos concretos), `Http/` (controllers, requests, resources).

**Criterio de aprobación:**
- [ ] `php artisan serve` levanta sin error.
- [ ] Carpetas de los 5 dominios existen, cada una con `Domain/Application/Infrastructure/Http` vacías (puedes dejar un `.gitkeep`).
- [ ] Reglas de dependencia escritas en `docs/architecture/DEPENDENCY-RULES.md`: un dominio solo puede depender de `Core`, nunca de otro dominio directamente (solo por contrato/evento).
- [ ] Docker Compose con backend + PostgreSQL arranca: `docker compose up -d` y `docker compose ps` muestra ambos `healthy`.

---

## Clase 3 — Contratos y modelo de datos

**Objetivo:** migraciones y DTOs mínimos para los 4 dominios, basados en `04-REUSE-MATRIX.md` (qué es A/B universal vs. C específico de dominio — no crear un `Customer` único ni un `Movement` genérico, eso ya está documentado como error en §8 de ese archivo).

Tablas mínimas por dominio (nombres orientativos, con `organization_id` y `site_id` en todas para aislamiento multiempresa — Matriz D-01):

- **Core:** `users`, `roles`, `permissions`, `organizations`, `sites`, `audit_logs`.
- **Warehouse:** `products`, `stock_balances`, `stock_movements`, `cycle_counts`, `cycle_count_lines`.
- **Orders:** `orders`, `order_lines`, `order_status_history`.
- **Crm:** `customers`, `contacts`, `customer_activities`.
- **Cashier:** `cash_sessions`, `cash_movements`, `cash_counts`.

```powershell
php artisan make:migration create_organizations_table
php artisan make:migration create_sites_table
# ...repetir por tabla, dentro de cada dominio en su propia carpeta de migraciones si separas por módulo
php artisan migrate
```

**Criterio de aprobación:**
- [ ] `php artisan migrate` corre sin error contra PostgreSQL (no SQLite — la investigación exige probar concurrencia real en Postgres, `17-TEST-PLAN` futuro).
- [ ] Cada tabla de dominio tiene `organization_id` con índice.
- [ ] Documento `docs/architecture/DATA-MODEL.md` lista cada tabla, su dueño (dominio) y qué otros dominios pueden **leer** (nunca escribir) esa tabla.
- [ ] Ningún dominio tiene foreign key directa a una tabla de otro dominio (se referencia por ID suelto + tabla de "referencias externas", no por FK de base de datos entre módulos).

---

## Clase 4 — Núcleo: identidad, permisos, auditoría

**Objetivo:** lo que todos los dominios necesitan sin que ninguno lo controle (Matriz A-01, A-05).

Implementar:
1. Autenticación con Laravel Sanctum (o Breeze/Fortify si prefieres UI de login).
2. Modelo `User` con pertenencia a `Organization` y rol.
3. Policies de Laravel para autorización por operación (no por pantalla).
4. Un `AuditLogger` que registre: actor, organización, acción, entidad, antes/después, timestamp — sin guardar contraseñas ni secretos (B-04).

```powershell
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan make:model Core/Infrastructure/Organization
php artisan make:policy OrderPolicy --model=Order
```

Pruebas obligatorias antes de seguir:
```powershell
php artisan test --filter=AuthorizationTest
php artisan test --filter=OrganizationIsolationTest
```

**Criterio de aprobación:**
- [ ] Un usuario de la Organización A **no puede** leer ni escribir datos de la Organización B (prueba automatizada, no solo manual).
- [ ] Una acción sin permiso devuelve 403, verificado en el servidor, no solo oculto en el frontend.
- [ ] `audit_logs` registra al menos: login, creación de pedido, apertura de caja (de prueba) — con actor y organización.
- [ ] Tests de este paso en verde: `php artisan test` sin fallos.

---

## Clase 5 — Dominio 1: Warehouse (WMS acotado)

**Objetivo:** el primer dominio de punta a punta — esto es el verdadero examen de la arquitectura (como dice tu propia nota: "que agregar una microapp sea más sencillo sin volver más difícil el mantenimiento").

Casos de uso mínimos (de `02-WMS.md` + `03-DOMAIN-SPECIFIC-RULES.md`, regla C-06/C-08):
- Registrar producto.
- Consultar saldo por producto/sede.
- Registrar movimiento de entrada/salida.
- Crear asignación de conteo cíclico.
- Registrar conteo (captura evidencia, **no** ajusta saldo automáticamente).
- Consultar diferencias pendientes de revisión.

Estructura dentro de `app/Domains/Warehouse/`:
- `Domain/StockBalance.php` (invariante: no permite saldo negativo sin política explícita).
- `Application/RegisterStockMovement.php` (caso de uso, transacción local).
- `Application/RegisterCycleCount.php`.
- `Infrastructure/EloquentStockRepository.php`.
- `Http/Controllers/StockController.php` (delega al caso de uso, no contiene reglas).

```powershell
php artisan make:test Domains/Warehouse/RegisterStockMovementTest --unit
php artisan make:test Domains/Warehouse/CycleCountTest --unit
php artisan test --filter=Warehouse
```

**Criterio de aprobación:**
- [ ] Un movimiento inválido (cantidad negativa sin motivo, producto inexistente) es rechazado con error tipado, no excepción genérica 500.
- [ ] Un conteo registra diferencia sin tocar `stock_balances` directamente (evidencia de que la regla C-06 se respetó).
- [ ] API expone al menos: `POST /api/v1/warehouse/movements`, `POST /api/v1/warehouse/counts`, `GET /api/v1/warehouse/products/{id}/balance`.
- [ ] Tests unitarios + de integración (contra Postgres real) en verde.
- [ ] Documentado en `docs/business/TRACEABILITY-MATRIX.md`: requisito → regla → caso de uso → test, para este dominio.

---

## Clase 6 — Dominio 2: Orders (OMS acotado)

**Objetivo:** repetir el ciclo de la Clase 5, pero ahora **reutilizando** Core (auth/permisos) y **consultando** (no modificando) Warehouse por contrato, no por tabla compartida.

Casos de uso mínimos:
- Crear pedido con líneas.
- Validar disponibilidad consultando Warehouse por un puerto/servicio (no por SQL directo a `stock_balances`).
- Transiciones de estado: `borrador → confirmado → en_preparación → cancelado` (reglas C-03/C-04: no editar libremente tras despacho).
- Cancelación según etapa.

**Criterio de aprobación:**
- [ ] Orders **nunca** hace `DB::table('stock_balances')` ni un `Eloquent` cruzado a modelos de Warehouse: la consulta pasa por una interfaz (`StockAvailabilityPort`) implementada en `Infrastructure/`.
- [ ] Un pedido no puede cancelarse después de cierto estado sin un caso de uso explícito de compensación (no un `update` directo al campo `status`).
- [ ] Tests que prueben: pedido válido, pedido con producto sin stock, cancelación en etapa inválida (rechazada).
- [ ] Documentas en `docs/architecture/REUSE-PATTERNS.md` cuánto código reutilizaste de Core vs. cuánto fue nuevo — esta métrica es la que responde si la arquitectura sirve.

---

## Clase 7 — Dominio 3: CRM acotado

**Objetivo:** cliente, contacto, historial — y el vínculo con Orders sin que CRM decida nada de pedidos (regla C-01/C-02: una oportunidad ganada no es una venta).

Casos de uso mínimos:
- Crear/actualizar cliente.
- Gestionar contactos.
- Vincular cliente a pedido (Orders referencia el ID de cliente; CRM no conoce el estado del pedido).

**Criterio de aprobación:**
- [ ] `Customer` vive solo en CRM; Orders guarda `customer_id` como referencia externa, no una copia mutable del cliente completo.
- [ ] Tests: crear cliente, actualizar contacto, consultar historial comercial básico.

---

## Clase 8 — Dominio 4: Cashier (Caja, recorte de ERP)

**Objetivo:** el dominio financiero más sensible — por eso va último antes de integrar, y con las reglas más estrictas (C-10: caja, pago, conciliación son ciclos separados; no "movement" genérico).

Casos de uso mínimos:
- Abrir sesión de caja (un usuario, una sede, un turno).
- Registrar ingreso/gasto con referencia opcional a comprobante.
- Calcular saldo esperado.
- Registrar conteo físico de efectivo.
- Calcular diferencia.
- Cerrar caja (solo si el usuario tiene permiso; no se puede cerrar dos veces).

**Criterio de aprobación:**
- [ ] No se puede cerrar una caja ya cerrada (prueba de concurrencia: dos cierres simultáneos, solo uno gana, el otro recibe conflicto explícito, no un segundo registro).
- [ ] No se puede modificar un movimiento de una sesión cerrada sin un caso de uso de corrección auditado (regla de "no editar silenciosamente", `05-ARCHITECTURAL-IMPLICACIONES.md §2.2`).
- [ ] Tests con Postgres real para la condición de carrera del cierre doble (usa `SELECT ... FOR UPDATE` o versión optimista, documenta cuál elegiste y por qué).

---

## Clase 9 — Integración entre dominios

**Objetivo:** probar el escenario crítico de `04-REUSE-MATRIX.md §10` (recompra CRM → pedido parcial OMS → despacho parcial WMS → pago parcial Caja → devolución) sin que ningún dominio "complete" al otro.

**Criterio de aprobación:**
- [ ] El escenario completo corre como test de integración y conserva simultáneamente: actividad CRM, pedido+remanente OMS, saldo confirmado WMS, ingreso de caja parcial — cada uno en su propia tabla, vinculados por ID de referencia.
- [ ] Ningún dominio escribe en la tabla de otro en este test.

---

## Clase 10 — Configuración modular (qué dominios usa cada microapp)

**Objetivo:** mecanismo simple (archivo de configuración o tabla `app_capabilities`) que determine qué dominios usa una microapp dada, sin convertir el núcleo en un motor de plugins complejo.

**Criterio de aprobación:**
- [ ] Una configuración que solo activa Warehouse funciona sin error de dependencia faltante.
- [ ] Una configuración con una dependencia inexistente falla con mensaje claro, no un error genérico.

---

## Clase 11 — Offline y sincronización (acotado a conteo cíclico)

**Objetivo:** un solo caso offline real — conteo cíclico en WMS — con outbox local, idempotencia, y el servidor como autoridad final (regla de `05-ARCHITECTURAL-IMPLICACIONES.md §8`: "guardado localmente" ≠ "confirmado").

**Criterio de aprobación:**
- [ ] Un conteo capturado sin conexión y reenviado dos veces (simulando reconexión duplicada) no crea dos registros (clave de idempotencia).
- [ ] El estado visible distingue `pendiente_envío`, `enviado`, `aceptado`, `rechazado`.

---

## Clase 11b — Spike de frontend: Inventario Cíclico (exploración de hardware y offline)

**Naturaleza:** spike exploratorio con **timebox de 3 a 5 días**, no arquitectura definitiva. Si al final del timebox ningún enfoque cumple el criterio de éxito de un aspecto, ese aspecto queda `BLOCKED` con evidencia — no se extiende el spike improvisando, se documenta y se decide en la Clase 14 si bloquea el piloto.

**Alcance explícito:** se construye **una sola microapp concreta** (Inventario Cíclico, sobre el dominio Warehouse de la Clase 5/11), contra el backend real (no mocks) para que la idempotencia de la Clase 11 se pruebe de verdad. Cualquier solución a offline, scanner, impresora o imágenes se escribe **dentro de esa app**, sin capa compartida, sin paquete de "frontend core". Al terminar, se documenta qué se tuvo que resolver — eso alimenta una futura decisión de qué vale la pena compartir entre microapps, no al revés. No se generaliza nada todavía.

**Por qué esta microapp y no COMERCIAL-LITE:** los requisitos de hardware (scanner, impresora, offline) son reales aquí — en bodega, sin red confiable — y no forzados como lo serían en un piloto comercial simple.

**Dispositivo(s) de prueba (fijar antes de empezar, no "cualquier celular"):** anota marca/modelo y sistema operativo exactos del equipo de bodega que se usará (ej. Android 13, gama media) en `docs/architecture/FRONTEND-SPIKE-RESULTS.md` antes de la primera prueba. Si hay más de un modelo en uso real, prueba en al menos dos.

**Objetivo:** validar, con evidencia real de dispositivo (no en el navegador de escritorio ni en emulador), cómo se comportan estos cinco aspectos antes de decidir tecnología de frontend para el resto de microapps:

| Aspecto | Qué probar | Criterio de éxito | Cómo falla de forma visible si no funciona |
|---|---|---|---|
| **Offline** | Capturar conteo sin red, cerrar/reabrir la app, reconectar, y repetir con **dos dispositivos** contando la misma zona | El conteo sobrevive el reinicio y se sincroniza una sola vez (idempotencia real — misma clave de la Clase 11); el servidor resuelve el conflicto de los dos dispositivos sin perder ningún conteo | Conteo duplicado en el backend, o uno de los dos dispositivos pierde su conteo silenciosamente |
| **Scanner** | Leer código de barras de producto (cámara o scanner Bluetooth/HID) en movimiento, con luz de bodega real | Lectura correcta en <1s, funciona sin red, tasa de error <5% en 20 lecturas seguidas | Falsos negativos frecuentes, o el scanner se desconecta al perder el foco de la app |
| **Impresora POS** | Imprimir un comprobante de conteo o diferencia, incluida una reimpresión del mismo comprobante | Conexión Bluetooth/USB estable, reimpresión sin duplicar el documento en el backend (usa idempotencia, no un botón que reenvía el caso de uso) | La app pierde la conexión Bluetooth tras poner la pantalla en reposo, o reimprimir crea un segundo registro |
| **Imágenes** | Foto de evidencia de un producto/diferencia, con batería al 20% y almacenamiento casi lleno | Captura, compresión antes de subir, no bloquea la UI mientras sube, falla con mensaje claro si no hay espacio | La app se cuelga al comprimir, o sube el archivo sin comprimir y agota los datos móviles |
| **Velocidad** | Lista de productos grande (500+) en el dispositivo real de bodega, con la app ya usada 30+ minutos (sin reiniciar) | Scroll fluido, búsqueda instantánea sobre datos ya descargados, sin depender de la red, sin degradarse con el uso prolongado | Lag notorio al buscar, o consumo de memoria creciente que termina cerrando la app |

**Decisión técnica que este spike debe responder con evidencia, no de antemano:**

| Opción | Lo que hay que comprobar en este spike | Riesgo si se elige sin esta evidencia |
|---|---|---|
| **PWA (Web Bluetooth/Web Serial)** | Si el navegador real del dispositivo soporta Web Bluetooth/Serial de forma estable para el scanner/impresora elegidos (no todos los navegadores Android lo soportan igual, y iOS lo restringe) | Descubrir en producción que la impresora o el scanner no se pueden conectar desde el navegador |
| **App nativa/Capacitor** | Costo real de empaquetar, firmar y distribuir actualizaciones a los dispositivos de bodega sin tienda de apps corporativa | Subestimar el esfuerzo de distribución/actualización frente a "solo abrir una URL" |

No hay opción preferida de antemano: la tabla de arriba (offline/scanner/impresora/imágenes/velocidad) es la que decide, dispositivo en mano.

**Criterio de aprobación del spike:**
- [ ] Los cinco aspectos de la tabla fueron probados en el/los dispositivo(s) real(es) fijados arriba (no solo en el emulador/navegador de escritorio).
- [ ] Cada aspecto quedó clasificado `PASS`, `PASS con mitigación` o `BLOCKED`, con la evidencia (captura, log, métrica) que lo sustenta — no una afirmación sin prueba.
- [ ] La decisión PWA vs. nativo quedó documentada en `docs/architecture/FRONTEND-SPIKE-RESULTS.md`, con la evidencia que la sustenta y la fecha/timebox usado.
- [ ] Ningún código de este spike se extrajo a una carpeta compartida — vive dentro de esta microapp únicamente.
- [ ] Se registró explícitamente qué de esto *podría* ser candidato a reutilizarse después (ej. el cliente de impresora, el manejo de idempotencia offline) — como lista de candidatos con quién lo necesitaría y por qué, no como decisión tomada.
- [ ] Si algún aspecto quedó `BLOCKED`, se registró su impacto sobre la Clase 12 (piloto) y la Clase 14 (evaluación): ¿el piloto puede avanzar sin ese aspecto, o queda detenido hasta resolverlo?

---

## Clase 12 — Microapp piloto: COMERCIAL-LITE

**Objetivo:** frontend mínimo (puede ser una colección de peticiones en Postman/Thunder Client primero, luego un frontend real) que combine los 4 dominios en un flujo: login → cliente → pedido → despacho (WMS) → ingreso de caja.

**Criterio de aprobación:**
- [ ] El flujo completo se ejecuta sin modificar código de dominio, solo orquestando las APIs ya existentes.
- [ ] Reporte de reutilización: cuánto código nuevo vs. reutilizado.

---

## Clase 13 — Pruebas integrales

**Objetivo:** ejecutar, no solo revisar: reglas de negocio, autorización, aislamiento, concurrencia, idempotencia, regresión — contra Postgres real, con comandos y resultados pegados en `docs/testing/TEST-RESULTS.md`.

**Criterio de aprobación:**
- [ ] Cada prueba clasificada PASS/FAIL/BLOCKED con comando y salida real (no "debería funcionar").

---

## Clase 14 — Evaluación arquitectónica

**Objetivo:** responder con evidencia si el monolito modular sirvió o si introdujo más complejidad que beneficio (tu propia nota: no es obligatorio defender Laravel o DDD si las pruebas dicen lo contrario).

**Criterio de aprobación:**
- [ ] Veredicto GO / REVISE / NO-GO en `docs/architecture/ARCHITECTURE-EVALUATION.md`, con justificación basada en las clases 1–13, no en opinión.

---

## Clase 15 — Documentación y versionado

**Objetivo:** que el proyecto lo pueda mantener una sola persona. README, ADRs, guía "cómo agregar un dominio nuevo".

---

## Clase 16 — Release experimental

**Objetivo:** `docker compose up` reproducible desde cero, informe final con las 10 preguntas de cierre (ver conversación original), sin afirmar "listo para producción" si solo es PoC.

---

## Cómo trabajar esto conmigo, clase por clase

1. Terminas los comandos de una clase en PowerShell.
2. Me pegas la salida real (sin secretos).
3. Verificamos juntos el criterio de aprobación de esa clase.
4. Solo entonces pasamos a la siguiente.

No saltamos clases aunque "parezca fácil": cada una es la base de la siguiente, y la Clase 5 (primer dominio completo) es la que de verdad decide si toda la arquitectura funciona.
