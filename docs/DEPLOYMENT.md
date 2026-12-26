# Despliegue en un VPS

## Arquitectura

Todo corre con `docker-compose.prod.yml`:

| Servicio | Qué hace |
|---|---|
| `web` | **Caddy**: HTTPS automático (Let's Encrypt), cabeceras de seguridad, archivos estáticos y paso a PHP |
| `app` | PHP 8.4 FPM con la aplicación. **Es el único que ejecuta las migraciones al arrancar** |
| `queue` | `queue:work`: notificaciones a profesionales de solicitudes nuevas |
| `scheduler` | `schedule:work`: `requests:expire` (15 min), `premium:expire` y `promotions:expire` (cada hora), `wallets:verify` (03:00) |
| `mysql` | MySQL 8.4, sin puerto publicado (solo red interna) |
| `redis` | Caché, sesiones y cola |
| `backup` | Respaldo diario de la base de datos y de los archivos, con retención |

**Imagen en etapas:** dependencias PHP sin las de desarrollo, luego el frontend compilado con Vite, luego PHP-FPM con OPcache y JIT. No se necesita Node en el servidor.

## Requisitos del servidor

- Ubuntu 22.04 o 24.04, con al menos 2 GB de RAM (recomendado 4 GB) y 2 vCPU.
- Docker Engine y el plugin Compose.
- Un dominio apuntando (registro A) a la IP del VPS.
- Puertos 80 y 443 abiertos y el resto cerrado:

```bash
ufw allow OpenSSH && ufw allow 80 && ufw allow 443 && ufw enable
```

## Primer despliegue

```bash
git clone https://github.com/beckaadam10-netizen/Saas_Independiente.git metaline && cd metaline
cp .env.production.example .env
nano .env    # APP_URL, APP_DOMAIN, ACME_EMAIL, contraseñas de BD (largas y aleatorias), correo SMTP

docker compose -f docker-compose.prod.yml build
# Generar APP_KEY y copiarla al .env:
docker compose -f docker-compose.prod.yml run --rm --no-deps --entrypoint php app artisan key:generate --show
docker compose -f docker-compose.prod.yml up -d

# Datos iniciales (catálogo, tarifas, paquetes, plan Premium y promociones; son idempotentes):
docker compose -f docker-compose.prod.yml exec app php artisan db:seed --class=CatalogSeeder --force
docker compose -f docker-compose.prod.yml exec app php artisan db:seed --class=PricingSeeder --force
# Primer administrador (pide la contraseña, mínimo 12 caracteres):
docker compose -f docker-compose.prod.yml exec app php artisan app:create-admin admin@tu-dominio.com
```

**Nunca** ejecutar `DemoSeeder` en producción: se niega a correr si `APP_ENV=production`.

Luego, desde **Administración → Pagos**, configurar los datos bancarios reales y el QR de pago. Revisar también Tarifas, Premium y Parámetros.

## Actualizar a una nueva versión

```bash
git pull
docker compose -f docker-compose.prod.yml build
docker compose -f docker-compose.prod.yml up -d   # app migra al arrancar; queue y scheduler se reinician con el código nuevo
```

Antes de actualizar, conviene sacar un respaldo manual:

```bash
docker compose -f docker-compose.prod.yml exec backup /bin/bash /backup.sh now
```

## Respaldos y recuperación

- **Diario, a las `BACKUP_HOUR` (03:00 La Paz),** en `./backups`:
  - `db-*.sql.gz`: volcado consistente con `--single-transaction`.
  - `files-*.tar.gz`: comprobantes, certificaciones, fotos y portafolios.
- **Retención:** `BACKUP_RETENTION_DAYS` (14).
- **Obligatorio: copiar los respaldos fuera del servidor.** Por ejemplo, con `rclone` a un almacenamiento S3 compatible, con un cron diario en el host:

```bash
0 4 * * * rclone copy /ruta/metaline/backups remoto:metaline-backups --max-age 48h
```

**Restaurar la base de datos:**

```bash
gunzip -c backups/db-AAAAMMDD-HHMM.sql.gz | docker compose -f docker-compose.prod.yml exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'
docker compose -f docker-compose.prod.yml exec app php artisan wallets:verify   # confirmar que las billeteras cuadran
```

**Restaurar los archivos:** extraer `files-*.tar.gz` y copiar `storage_private` y `storage_public` a los volúmenes de Docker con el mismo nombre.

Probar una restauración en un entorno aparte al menos una vez por trimestre.

## Seguridad en producción

- `APP_DEBUG=false`, HTTPS forzado (`URL::forceScheme`), HSTS, `X-Frame-Options DENY`, `nosniff`. Cookies de sesión seguras, cifradas y `SameSite=lax`.
- MySQL y Redis no exponen puertos. El `.env` nunca va al repositorio (`.gitignore` y `.dockerignore`).
- Los archivos privados (`storage/app/private`) solo se sirven a través de rutas autorizadas; Caddy responde 404 a cualquier intento directo.
- `wallets:verify` corre a diario y deja en el log como crítico cualquier billetera descuadrada.
- **Revisión de logs:**

```bash
docker compose -f docker-compose.prod.yml logs -f app queue scheduler
```

## Monitoreo mínimo recomendado

- **Disponibilidad:** un monitor externo (UptimeRobot o similar) sobre `https://tu-dominio/up`.
- **Alertas** por log crítico (descuadre de billeteras) y por fallo del respaldo.
- **Mapas:** con mucho tráfico, reemplazar los mosaicos públicos de OpenStreetMap por un proveedor con acuerdo de uso (ver `GEOLOCATION.md`).
