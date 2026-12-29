# Caja v1: entorno local de prueba

Esta guía prepara datos ficticios aislados para probar Caja v1 con Laravel y PostgreSQL. No usa datos productivos. El repositorio incluye Compose para PostgreSQL y la aplicación, pero Composer, Node y los activos del frontend deben estar instalados o generados antes de abrir la página.

## Requisitos

- Docker Desktop iniciado (Docker Compose v2).
- Node.js 22.18 o posterior y npm.

## Preparación

Desde `core-concept-test`:

```powershell
Copy-Item .env.example .env
```

En `.env`, reemplaza `DB_PASSWORD` por una contraseña local aleatoria. `ENVAX_LOCAL_POS_PASSWORD` es la clave de las cuentas ficticias; puedes cambiarla antes de sembrar usuarios.

```powershell
docker compose up -d postgres
docker compose run --rm --no-deps --user root app composer install
docker compose run --rm --no-deps --user root app chown -R www-data:www-data /var/www/html/vendor
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm --no-deps app php artisan wayfinder:generate --with-form
npm ci
npm run build
docker compose run --rm app php artisan migrate --seed
docker compose up -d app
```

Abre `http://127.0.0.1:18000/envax-pos-local-integration/cash` e inicia sesión con una de estas cuentas. Las dos usan el valor local de `ENVAX_LOCAL_POS_PASSWORD`:

| Rol | Correo |
| --- | --- |
| Cajero | `pos-integration@envax.local` |
| Supervisor | `caja-supervisor@envax.local` |

El seeder se niega a crear los fixtures si `APP_ENV` no es `local` o si la contraseña tiene menos de 16 caracteres. Los nombres, la organización, la sucursal, el producto, el cliente y el inventario llevan marca de ficticios.

## Recorrido de Caja

1. Entra como cajero y abre el turno con una base inicial en COP.
2. Registra un ingreso manual y revisa saldo e historial; recarga el navegador para comprobar que el turno se recupera desde la API.
3. Solicita un gasto con categoría, descripción y, opcionalmente, soporte PDF, JPG o PNG. El gasto pendiente no descuenta efectivo.
4. Cierra sesión, entra como supervisor y aprueba el gasto. La aprobación crea el egreso y queda en auditoría.
5. Registra un relevo a otro cajero elegible con conteo de billetes y monedas.
6. Registra el arqueo por denominaciones. Una diferencia pasa a revisión y requiere permiso de aprobación para cerrar.
7. Vuelve a Historial para consultar turnos, movimientos, gastos, arqueos, relevos y comprobantes.

## Comprobación en PostgreSQL

La aplicación informa éxito únicamente después de que las operaciones responden desde la API. Para revisar las filas directamente, ejecuta `docker compose exec postgres psql -U envax_local -d envax_local` y consulta las tablas `cash_sessions`, `cash_movements`, `cash_expenses`, `cash_counts`, `cash_handoffs` y `audit_logs`. La base se conserva en el volumen Compose `envax-pos-v1-local-postgres-20261228`; `docker compose down -v` elimina esos datos.

Antes de ejecutar las pruebas de PostgreSQL, crea la base separada que pide `phpunit.postgres.xml`:

```powershell
docker compose exec postgres createdb -U envax_local envax_local_test
```

Las pruebas automatizadas de Caja contra PostgreSQL se ejecutan con:

```powershell
docker compose run --rm app php artisan test --configuration=phpunit.postgres.xml tests/Feature/Cash tests/Feature/Auth/LocalPosIntegrationSeederTest.php
```

No se debe marcar Caja v1 como verificada hasta que esas pruebas y el recorrido anterior se hayan ejecutado en un equipo con PHP y Docker funcionando.
