# Guía de Producción

## 1) Build y dependencias

```bash
composer install --no-dev --optimize-autoloader
composer update laravel/framework

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

npm ci
npm run build
```

## 2) Migraciones y seed

```bash
php artisan migrate --force
# (opcional) crear admin por primera vez
php artisan db:seed --class=AdminUserSeeder
```

Si vienes de un esquema antiguo, aplica también la migración incremental que agrega `content_sha256` y elimina columnas viejas (`normalized_url`, `content_hash`).

## 3) Variables de entorno (.env)

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio`
- Sesión: `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`
- Queue/cache: `QUEUE_CONNECTION=database`, `CACHE_STORE=database|redis`
- Sanctum (si SPA): `SANCTUM_STATEFUL_DOMAINS=...`, `SESSION_DOMAIN=.tu-dominio.com`
- ML: `ML_SERVICE_URL`, `ML_SERVICE_TOKEN`, `ML_TIMEOUT`, `ML_CONNECT_TIMEOUT`
- Crawler/Extract: `CRAWLER_UA`, `EXTRACT_HTTP_TIMEOUT`, `EXTRACT_CONNECT_TIMEOUT`

## 4) Scheduler y Workers

- Cron: ver `deploy/cron.txt`
- Supervisor (queue workers): ver `deploy/supervisor-queue-worker.conf`

## 5) Servidor web

- Nginx ejemplo: `deploy/nginx.conf.example` (docroot en `public/`)
- HTTPS forzado y HSTS (si aplica)

## 6) Salud y observabilidad

- Health API: `GET /api/v1/health` (DB/ML)
- Health consola: `php artisan alerts:check --hours=24`
- Logs: nivel `info` y rotación (sistema o daily)

## 7) Pruebas manuales mínimas

- Registro/login, CSRF y sesiones
- Listado/búsqueda y detalle de noticias
- Votar (bloqueo de doble voto)
- Predicción ML (estado OK y caída)
- Moderación (decidir y ver recálculo)
- Ingesta `php artisan news:fetch`

