# Validación PostgreSQL

## Evidencia ejecutada

- Docker Desktop iniciado y daemon disponible.
- `core-comercial-postgres` levantado con `docker compose up -d postgres`.
- Healthcheck PostgreSQL en estado `healthy`.
- Migraciones `0001_...` a `2026_11_04_000030_add_order_payment_reference.php` ejecutadas con `php artisan migrate:fresh --force`.
- Suite completa ejecutada contra PostgreSQL 16 usando un contenedor PHP 8.4 temporal con `pdo_pgsql`.

Resultado: **134 pruebas aprobadas, 2 omitidas, 504 assertions**.

Los dos skips corresponden a escenarios de Fortify 2FA deshabilitados en la configuración del proyecto; no son fallas de migración ni de los dominios implementados.

## Correcciones descubiertas

La ejecución PostgreSQL detectó supuestos SQLite-only en pruebas existentes:

1. IDs de organización hardcodeados (`1`, `2`) que no son estables cuando PostgreSQL conserva secuencias.
2. Una prueba que capturaba una violación FK y continuaba en la misma transacción abortada.

Las pruebas ahora usan IDs de las entidades creadas y aíslan la violación FK en una transacción/savepoint.

## Límite de la evidencia

La validación usa PostgreSQL real y migraciones reales, pero el PHP local de Herd no tiene `pdo_pgsql`; la ejecución se hizo dentro de un contenedor temporal. No se ejecutó `npm run build`, de acuerdo con `AGENTS.md`.
