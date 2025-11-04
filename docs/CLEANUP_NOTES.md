# Limpieza y Razonamiento

Eliminados (temporales/duplicados/ajenos al proyecto Laravel):

- `temp_api.php`, `temp_auth.php`: bocetos de rutas fuera de `routes/`.
- `temp_before_env_dump.txt`: volcado de variables (contiene secretos).
- `package.json`, `package-lock.json` (raíz) y `node_modules/` (raíz): redundantes; el frontend vive en `fact-check-bolivia/`.
- `fact-check-bolivia/Nuevo Documento de texto.txt`: archivo vacío.
- `fact-check-bolivia/tmp_seeder.txt`: seeder duplicado (existe `database/seeders/NewsSourcesSeeder.php`).
- `ml-service/.venv/`: entorno virtual, no debe versionarse.

Correcciones de modelos:

- `NewsSource::$fillable` alineado con migración (removido `robots_url`).
- `ScrapeLog::$fillable` actualizado a columnas reales: `source_id`, `target_url`, `result`, `http_code`, `message`.

Documentación y comentarios:

- Se añadieron docblocks a servicios y controladores clave.
- Se agregó `docs/ARCHITECTURE.md` con el flujo del sistema.

