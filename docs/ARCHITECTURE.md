# Arquitectura (Resumen)

## Flujo de Ingesta
- Sources (`news_sources`) definen feeds RSS/API.
- `IngestService` recorre fuentes permitidas:
  - Respeta `robots.txt` vía `RobotsService` (allow/deny, crawl delay).
  - Descarga y parsea RSS/Atom, normaliza URLs (`UrlNormalizer`).
  - Deduplica (`DedupeService`) y crea `news` nuevas.

## Extracción de Cuerpo
- `ArticleExtractor` descarga HTML y extrae el cuerpo del artículo con:
  1) Readability, 2) selectores comunes, 3) meta description, 4) body plano.

## Votación y Estado
- `Vote` registra votos por noticia.
- `NewsDomainService` recalcula contadores y estado (`pending|community|quarantine`).

## Predicción ML
- `MLClientService` consume `/predict` del microservicio (ver `config/services.php`).
- `PredictController` y `NewsPredictController` exponen endpoints API para predicciones.

## Web y API
- Rutas Web en `routes/web/*.php`: listado/detalle, votar, dashboard, auth.
- API v1 en `routes/api.php`: auth, news, votes, sources, health y admin logs.

## Programación
- Comandos en `app/Console/Commands/*`.
- Endpoint de cron: `GET /cron/ingest?key=CRON_SECRET` (ver `routes/web.php`).

