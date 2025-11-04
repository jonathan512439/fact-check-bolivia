<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de fuente de noticias (RSS/API) utilizada por la ingesta.
 *
 * Campos principales:
 * - nombre: Nombre visible de la fuente
 * - tipo:   "rss" | "api"
 * - url:    URL del feed RSS o endpoint
 * - allow_fetch: Permite/pausa la ingesta de esta fuente
 * - crawl_delay: Segundos de espera sugeridos entre fetches
 * - robots_txt_url: URL explícita de robots.txt (opcional)
 */
class NewsSource extends Model
{
    protected $table = 'news_sources';

    // Alineado con la migración 2025_09_04_104310_create_news_sources_table.php
    protected $fillable = [
        'nombre', 'tipo', 'url', 'allow_fetch', 'crawl_delay', 'robots_txt_url',
    ];

    /**
     * Relación con noticias publicadas/recopiladas desde esta fuente.
     */
    public function news()
    {
        return $this->hasMany(News::class, 'source_id');
    }
}
