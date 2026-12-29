# ENVAX OS — estado de infraestructura local y servicios existentes

**Revisión:** 2026-12-28 (hora local Colombia)
**Entorno:** `D:\ENVAX-OS\ENVAX-CORE-WORKTREE`, rama `integration/envax-pos-v1-worktree`
**Alcance:** comprobaciones de solo lectura en servicios remotos; configuración local limitada al entorno de integración. Sin cambios de esquema/datos cloud, despliegues, DNS, secretos remotos ni servicios facturables.

## Matriz

| Área | Estado | Evidencia / límite |
|---|---|---|
| Laravel Core | CONFIGURADO | Laravel 13 en `core-concept-test`; suite PHP usa SQLite en memoria. |
| PostgreSQL Compose | CONFIGURADO | Servicio `postgres:16-alpine`; conexión de host limitada a `127.0.0.1`; nombre/usuario/clave se parametrizan desde `.env`. |
| `.env` local | CONFIGURADO | Creado desde `.env.example` con `APP_KEY` y contraseña DB aleatorias locales. Está ignorado por Git; no copiar secretos a informes ni repositorios. |
| Sintaxis Compose | PROBADO | `docker compose config -q` terminó correctamente, sin imprimir variables secretas. Esto valida configuración, no arranque ni conectividad. |
| Docker daemon | PENDIENTE / BLOQUEADO | Se intentó iniciar Docker Desktop en segundo plano; `docker info` sigue sin conectar a `dockerDesktopLinuxEngine`. WSL status fue denegado en este contexto de ejecución. No se creó contenedor ni volumen. |
| PostgreSQL Windows existente | NO USADO | El servicio `postgresql-x64-17` figura `Running`; no se inspeccionaron bases ni se conectó Laravel para evitar tocar un datastore local preexistente de dueño/uso no verificado. |
| Driver PostgreSQL de PHP host | PENDIENTE / BLOQUEADO | PHP local muestra `PDO`, `pdo_mysql`, `pdo_sqlite`; no tiene `pdo_pgsql` ni DLL disponible en el directorio de extensiones inspeccionado. Laravel host no puede hablar con PostgreSQL hasta habilitar el driver o usar runtime PHP en contenedor. |
| Migraciones contra PostgreSQL | PENDIENTE | No se ejecutaron: el servicio no está disponible y no se debe confundir SQLite de pruebas con PostgreSQL. |
| POS ↔ API real | PENDIENTE | POS RC050 conserva `localStorage`; no se configuró ni probó un cliente autenticado contra Core. |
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

1. Iniciar Docker Desktop de forma manual y confirmar que el daemon esté disponible.
2. Instalar/habilitar `pdo_pgsql` para PHP de host **o** acordar/crear imagen PHP de desarrollo con la extensión; no correr migraciones hasta que la conexión vaya a la DB local aislada.
3. Arrancar PostgreSQL local, verificar health y persistencia de una DB vacía y ejecutar migraciones del worktree.
4. Probar API autenticada/tenant contra esa DB; después implementar el adaptador POS y pruebas E2E. No enlazar servicios cloud en ese paso.

## Comandos/evidencias

- `docker compose config -q` → configuración válida.
- `docker info --format '{{.ServerVersion}}'` → daemon no disponible, pipe `dockerDesktopLinuxEngine` ausente incluso tras intentar iniciar Docker Desktop.
- `Get-Service postgresql-x64-17` → `Running`; servicio existente se dejó intacto y sin conexiones.
- `php -m` → `PDO`, `pdo_mysql`, `pdo_sqlite`; `pdo_pgsql` ausente.
- `supabase_list_projects` (ambas cuentas) → activo/inactivo confirmados.
- `supabase_list_tables` + `pg_policies` + advisors de security/performance/health → esquema/estado revisados, solo lectura.
- Cloudflare GET `/accounts`, `/accounts/{id}/workers/scripts` y `/accounts/{id}/r2/buckets` → cuentas y recursos inventariados, solo lectura.
