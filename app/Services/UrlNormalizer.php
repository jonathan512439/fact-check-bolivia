<?php

namespace App\Services;

/**
 * Normalización de URLs: limpia trackers, AMP y estandariza esquema/host/path.
 */
class UrlNormalizer
{
    /**
     * Devuelve una URL normalizada o null si $url es vacío.
     * - Remueve parámetros de tracking comunes (utm_*, fbclid, gclid, etc.)
     * - Elimina sufijos AMP y barras finales redundantes
     * - Ordena query params
     */
    public function normalize(?string $url): ?string
    {
        if (!$url) return null;
        $url = trim($url);

        // quita fragmentos
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return $url;

        $scheme = strtolower($parts['scheme']);
        $host   = strtolower($parts['host']);
        $path   = $parts['path'] ?? '';
        $query  = $parts['query'] ?? '';

        // limpia tracking
        parse_str($query, $qs);
        foreach (array_keys($qs) as $k) {
            if (preg_match('/^(utm_|fbclid$|gclid$|yclid$|mc_cid$|mc_eid$|igshid$|mkt_|spm$|__twitter_impression$|ref$|share$)/i', $k)) {
                unset($qs[$k]);
            }
        }
        // remove AMP param
        unset($qs['amp']);
        ksort($qs);
        $newQuery = http_build_query($qs);

        // normaliza path (quita / final redundante)
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }
        // elimina sufijo /amp
        if (preg_match('#/(?:amp)(/)?$#i', $path)) {
            $path = preg_replace('#/(?:amp)(/)?$#i', '', $path);
        }

        $norm = "{$scheme}://{$host}{$path}";
        if ($newQuery) $norm .= '?'.$newQuery;
        return $norm;
    }
}
