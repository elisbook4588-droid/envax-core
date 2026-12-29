# ENVAX OS — estado de infraestructura local y servicios existentes

**Revisión:** 2026-12-28 (hora local Colombia)
**Entorno:** `D:\ENVAX-OS\ENVAX-CORE-WORKTREE`, rama `integration/envax-pos-v1-worktree`
**Alcance:** comprobaciones de solo lectura en servicios remotos; configuración local limitada al entorno de integración. Sin cambios de esquema/datos cloud, despliegues, DNS, secretos remotos ni servicios facturables.

## Matriz

| Área | Estado | Evidencia / límite |
|---|---|---|
| Laravel Core | PROBADO LOCAL | Laravel 13 en `core-concept-test`; Compose runtime usa `serversideup/php:8.4-fpm-nginx` con `pdo_pgsql`, enlazado solo a `127.0.0.1:18000`. `GET /up` devuelve 200. |
| PostgreSQL Compose | PROBADO | Servicio `postgres:16-alpine`, proyecto Compose `envax-pos-v1-local`, puerto host `127.0.0.1:55432` y volumen nuevo `envax-pos-v1-local-postgres-20261228`. `pg_isready` pasó; 35 migraciones aplicadas y persistieron tras reiniciar el contenedor. |
| `.env` local | CONFIGURADO | Creado desde `.env.example` con `APP_KEY` y contraseña DB aleatorias locales. Está ignorado por Git; no copiar secretos a informes ni repositorios. |
| Sintaxis Compose | PROBADO | `docker compose config -q` terminó correctamente, sin imprimir variables secretas. |
| Docker daemon | PROBADO | Docker Engine 29.8.0 quedó arriba. Se verificaron nombres de contenedores existentes y no se tocaron. |
| PostgreSQL Windows existente | NO USADO | `postgresql-x64-17` figura `Running`; sus bases no se inspeccionaron y Laravel no se conectó a ese servicio. |
| Driver PostgreSQL de PHP host | PENDIENTE | PHP local aún no tiene `pdo_pgsql`; Laravel web y pruebas usan runtime PHP en contenedor. |
| Migraciones contra PostgreSQL | PROBADO | 35 migraciones aplicadas en `envax_local`; la DB separada `envax_local_test` fue migrada por PHPUnit. Ambas viven dentro del volumen nuevo. |
| API autenticada y sesión de navegador | PROBADO PARCIAL | Las rutas API usan middleware `web` más `auth`/`verified`; `GET /api/v1/session` existe y entrega identidad mínima; 2 tests / 5 assertions pasan en PostgreSQL. Browser confirmó `Core: sin sesión` y enlace a login. Login real, cookies/CSRF y autorización de mutaciones aún no probados en navegador. |
| POS ↔ API real | PROBADO PARCIAL | RC050 consulta sesión por `GET /api/v1/session` y dispone de clientes API tipados para búsqueda de producto por SKU y saldo. `npm test` y `npx tsc --noEmit` pasan. No están conectados a la UI/checkout. La DB local revisada tiene 0 productos y 0 clientes; POS demo usa datos ficticios y carece de SKU Core. |
| IndexedDB / sincronización | PENDIENTE | El POS actual tiene persistencia local documentada como prototipo; no hay prueba de sync multi-dispositivo. |
| Laravel Queue / Redis / scheduler | NO NECESARIO ahora | No se incorporan por anticipado: no se identificó una carga async de POS que los requiera para el primer loop local. |
| Filament | NO CONFIGURADO | No se agregó; el panel interno no es requisito para probar checkout/API y sumaría dependencia antes de fijar contratos. |
| Cloudflare — Acaceres163 | REVISADO (solo lectura) | API lista una cuenta. Se encontraron Workers y buckets R2 existentes, incluidos recursos ENVAX con nombres de producción/staging. No se cambió ninguna configuración. |
| Cloudflare — Gustav | REVISADO (solo lectura) | API lista una cuenta, con Workers y buckets R2 existentes. No se cambió ninguna configuración. |
| Supabase `mlhjhxzhwnnznjcrusjx` | REVISADO (solo lectura) | Estado `ACTIVE_HEALTHY`, Postgres 17.12; esquema público contiene tablas Laravel y CRM/WhatsApp no vacías. No es una base vacía ni se selecciona como fuente transaccional del POS. |
| Seguridad Supabase activo | PENDIENTE / RIESGO | Tablas públicas consultadas reportan RLS habilitado, pero la consulta a `pg_policies` devolvió cero políticas; advisor reportó 21 tablas `rls_enabled_no_policy`. La tabla `channels` incluye columna `access_token`; no se leyó ningún valor. Revisar acceso/uso con responsables antes de cualquier integración. |
| Supabase `qbizucgskvlarcmslunf` | REVISADO (solo lectura) | Estado `INACTIVE`; no se consultaron tablas ni se hicieron cambios. |

## Decisión de arquitectura

- Laravel + PostgreSQL local se mantienen como destino para la autoridad transaccional POS; Compose solo expone PostgreSQL en loopback.
- Cloudflare ya tiene recursos ENVAX de producción/staging. No crear, desplegar ni conectar Worker/R2 nuevo sin verificar su finalidad específica; DNS, TLS y multimedia son responsabilidades separadas del backend de ventas.
- Supabase activo es un proyecto existente de CRM/WhatsApp con datos y estructura operativa, no un sandbox libre. No conectar POS ni mover datos antes de revisar propietarios, autenticación, políticas y contratos. El proyecto inactivo no se reutiliza por ahora.
- La sincronización offline debe transportar operaciones idempotentes hacia Laravel; IndexedDB es caché/cola local, no segunda fuente de verdad financiera.

## Próximas acciones locales

1. Probar login/API con navegador y cookies CSRF reales contra Laravel local.
2. Acordar y codificar identificadores compartidos SKU/cliente y contrato de checkout; recién después integrar mutaciones POS al Core.
3. Implementar adaptador de negocio, outbox offline idempotente y pruebas E2E local↔API↔PostgreSQL. No enlazar servicios cloud en esa fase.

## Comandos/evidencias

- `docker compose config -q` → configuración válida.
- `docker info --format '{{.ServerVersion}}'` → `29.8.0`.
- `docker compose -p envax-pos-v1-local exec postgres pg_isready` → acepta conexiones; reinicio del contenedor conservó 35 migraciones.
- `./vendor/bin/phpunit -c phpunit.postgres.xml` en PHP 8.4.27 + `pdo_pgsql` efímero → **140 tests, 516 assertions, 2 skipped, exit 0**.
- Compose Laravel app → healthy; `GET http://127.0.0.1:18000/up` → 200; API sin sesión → 401.
- POS RC050 → `npm test` pasa incluidos todos los invariants existentes y `core API session contract PASS`; `npx tsc --noEmit` → exit 0. Sin build.
- Consulta de solo lectura con Artisan al PostgreSQL local aislado → `products=0`, `customers=0`; por eso no se inventa correspondencia para datos de demostración.
- `Get-Service postgresql-x64-17` → `Running`; servicio existente se dejó intacto y sin conexiones.
- `php -m` → `PDO`, `pdo_mysql`, `pdo_sqlite`; `pdo_pgsql` ausente.
- `supabase_list_projects` (ambas cuentas) → activo/inactivo confirmados.
- `supabase_list_tables` + `pg_policies` + advisors de security/performance/health → esquema/estado revisados, solo lectura.
- Cloudflare GET `/accounts`, `/accounts/{id}/workers/scripts` y `/accounts/{id}/r2/buckets` → cuentas y recursos inventariados, solo lectura.
