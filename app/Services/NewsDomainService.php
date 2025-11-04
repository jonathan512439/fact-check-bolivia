<?php

namespace App\Services;

use App\Models\News;
use App\Models\Vote;
use Illuminate\Support\Str;

/**
 * Reglas de negocio a nivel de dominio de noticias:
 * - Normalización de URLs (simple)
 * - Recomputo de contadores/estado según votos y umbrales
 */
class NewsDomainService
{
    const MIN_VOTES = 50;
    const CONSENSUS = 0.80; // 80%
    private int $minVotes = 50;
    private float $consensusPct = 0.80;

    /** Normaliza una URL (filtro utm_*, ordena query, conserva host/path). */
    public static function normalizeUrl(?string $url): ?string
    {
        if (!$url) return null;
        $parts = parse_url($url);
        if (!$parts) return $url;

        $scheme = strtolower($parts['scheme'] ?? 'http');
        $host   = strtolower($parts['host'] ?? '');
        $path   = $parts['path'] ?? '';
        $query  = $parts['query'] ?? '';

        // filtra utm_* y ordena query params
        parse_str($query, $q);
        $q = array_filter($q, fn($v, $k) => !Str::startsWith(strtolower($k), 'utm_'), ARRAY_FILTER_USE_BOTH);
        ksort($q);
        $query = http_build_query($q);

        $norm = $scheme.'://'.$host.$path.($query ? '?'.$query : '');
        return $norm;
    }

    /**
     * Recalcula votos agregados, score efectivo y estado de la noticia.
     * Marca como 'community' cuando hay consenso >= 80% con al menos 50 votos.
     */
    public function recomputeCountersAndStatus(News $news): void
    {
        // Recalcular votos desde tabla votes (fuente de verdad)
        $total = $news->votes()->count();
        $positivos = $news->votes()->where('valor', 1)->count();

        // score simple (sin reputación)
        $eff = $total > 0 ? ($positivos / $total) : 0.0;

        $status = $news->status;
        if ($total >= self::MIN_VOTES) {
            $status = ($eff >= self::CONSENSUS) ? 'community' : 'pending';
            // Nota: si tienes reglas de quarantine, ajústalo aquí
        }

        $news->total_votes = $total;
        $news->effective_score = round($eff, 4);
        $news->status = $status;
        $news->save();

        $agg = Vote::selectRaw("
            SUM(CASE WHEN valor=1 THEN 1 ELSE 0 END) as real_count,
            SUM(CASE WHEN valor=0 THEN 1 ELSE 0 END) as fake_count,
            COUNT(*) as total
        ")->where('news_id', $news->id)->first();

        $total = (int) ($agg->total ?? 0);
        $real  = (int) ($agg->real_count ?? 0);
        $fake  = (int) ($agg->fake_count ?? 0);

        // effective_score simple (proporción de 'real')
        $effective = $total > 0 ? round($real / $total, 4) : 0.0;

        $status = 'pending';
        if ($total >= $this->minVotes) {
            // “community” si la proporción es sólida (≥ 0.80) hacia cualquiera de los lados
            if ($effective >= $this->consensusPct || (1 - $effective) >= $this->consensusPct) {
                $status = 'community';
            } else {
                $status = 'quarantine'; // alcanzó mínimo de votos pero sin consenso
            }
        }

        $news->votos_real       = $real;
        $news->votos_fake       = $fake;
        $news->total_votes      = $total;
        $news->effective_score  = $effective;
        $news->status           = $status;
        $news->save();
    }
}
