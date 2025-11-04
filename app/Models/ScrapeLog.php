<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de eventos de scraping/ingesta por fuente.
 *
 * Tabla: scrape_log
 * Columnas (ver migración 2025_09_04_104313_create_scrape_log_table.php):
 * - source_id (nullable)
 * - target_url (nullable)
 * - result: 'OK' | 'ERROR' | 'robots_disallow'
 * - http_code (nullable)
 * - message (nullable)
 */
class ScrapeLog extends Model
{
    protected $table = 'scrape_log';

    // Alineado con la estructura real de la tabla
    protected $fillable = [
        'source_id', 'target_url', 'result', 'http_code', 'message',
    ];
}
