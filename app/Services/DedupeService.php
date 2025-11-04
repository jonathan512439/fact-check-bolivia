<?php

namespace App\Services;

use App\Models\News;
use App\Models\NewsAlias;
use Illuminate\Support\Str;

class DedupeService
{
    public static function normalizeUrl(?string $url): ?string
    {
        if (!$url) return null;
        $parts = parse_url($url);
        if (!$parts) return $url;

        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host   = strtolower($parts['host'] ?? '');
        $path   = $parts['path'] ?? '';
        $query  = $parts['query'] ?? '';

        parse_str($query, $q);
        // quita utm_*
        $q = array_filter($q, fn($v,$k) => !Str::startsWith(strtolower($k), 'utm_'), ARRAY_FILTER_USE_BOTH);
        ksort($q);
        $query = http_build_query($q);

        return $scheme.'://'.$host.$path.($query ? '?'.$query : '');
    }

    public static function contentHash(string $text): string
    {
        $norm = preg_replace('/\s+/', ' ', trim($text ?? ''));
        return hash('sha256', $norm);
    }

    /**
     * Inserta o aliasa una noticia:
     * - Si existe URL normalizada (enlace): crea alias y retorna canónica.
     * - Si no, compara por content_sha256.
     */
    public function upsertNews(array $data): News
    {
        $normalized   = self::normalizeUrl($data['enlace'] ?? null);
        $contentHash  = self::contentHash($data['texto'] ?? '');

        // 1) URL exacta normalizada
        if ($normalized) {
            $existing = News::where('enlace', $normalized)->first();
            if ($existing) {
                // crea alias si la URL original difiere
                if (!empty($data['enlace']) && $data['enlace'] !== $normalized) {
                    NewsAlias::firstOrCreate([
                        'canonical_id' => $existing->id,
                        'alias_url'    => $data['enlace'],
                    ]);
                }
                return $existing;
            }
        }

        // 2) Hash de contenido
        if ($contentHash) {
            $same = News::where('content_sha256', $contentHash)->first();
            if ($same) {
                if (!empty($data['enlace'])) {
                    NewsAlias::firstOrCreate([
                        'canonical_id' => $same->id,
                        'alias_url'    => $data['enlace'],
                    ]);
                }
                return $same;
            }
        }

        // 3) Crear nueva canónica
        $news = new News();
        $news->source_id      = $data['source_id'];
        $news->user_id        = $data['user_id'] ?? null;
        $news->titulo         = $data['titulo'];
        $news->texto          = $data['texto'];
        // Guardar URL normalizada en 'enlace'
        $news->enlace         = $normalized ?: ($data['enlace'] ?? '');
        $news->content_sha256 = $contentHash;
        $news->published_at   = $data['published_at'] ?? null;
        $news->first_seen_at  = now();
        $news->status         = 'pending';
        $news->save();

        return $news;
    }
}
