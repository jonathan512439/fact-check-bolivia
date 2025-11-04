<?php
namespace App\Services;

use App\Models\News;
use App\Models\NewsSource;
use App\Models\ScrapeLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;

class IngestService
{
    private Client $http;

    public function __construct(
        private UrlNormalizer $normalizer,
        private ArticleExtractor $extractor,
        private RobotsService $robots
    ) {
        $this->http = new Client([
            'timeout'         => 10.0,
            'connect_timeout' => 5.0,
            'http_errors'     => false,
            'headers'         => [
                'User-Agent'      => env('CRAWLER_UA', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124 Safari/537.36'),
                'Accept'          => 'application/rss+xml, application/atom+xml, application/xml;q=0.9, text/xml;q=0.8, */*;q=0.7',
                'Accept-Language' => 'es-419,es-ES;q=0.95,es;q=0.9,en;q=0.3',
            ],
        ]);
    }

    public function run(?int $limitPerSource = 50): array
    {
        $sources = NewsSource::where('allow_fetch', true)->orderBy('id')->get();
        $summary = ['sources' => $sources->count(), 'created' => 0, 'skipped' => 0];
        foreach ($sources as $s) {
            $this->processSource($s, $limitPerSource, $summary);
        }
        return $summary;
    }

    public function runForSources(array $sourceIds, ?int $limitPerSource = 50): array
    {
        $sources = NewsSource::whereIn('id', $sourceIds)->where('allow_fetch', true)->get();
        $summary = ['sources' => $sources->count(), 'created' => 0, 'skipped' => 0];
        foreach ($sources as $s) {
            $this->processSource($s, $limitPerSource, $summary);
        }
        return $summary;
    }

    private function processSource(NewsSource $s, ?int $limitPerSource, array &$summary): void
    {
        $rss = $this->fetchRssSmart($s->url);
        if (!$rss) {
            $this->log($s->id, $s->url, 'FEED_ERROR', null, 'RSS vacío o no disponible', null);
            return;
        }
        $items = $this->parseRssItems($rss);
        $this->log($s->id, $s->url, 'FEED_OK', 200, null, count($items));
        $count = 0;

        foreach ($items as $it) {
            if ($limitPerSource && $count >= $limitPerSource) break;

            $title = trim($it['title'] ?? '');
            $link  = trim($it['link'] ?? '');
            $guid  = trim($it['guid'] ?? '');
            $desc  = $this->cleanFeedSnippet($it['description'] ?? '');
            $pubRaw = $it['pubDate'] ?? '';
            $pubAt  = $this->tryParseDate($pubRaw);

            if (!$link && $guid) { $link = $guid; }
            if (!$title || !$link) {
                $this->log($s->id, $link ?: null, 'SKIP_EMPTY_FIELDS', null, 'Falta título o enlace', null);
                $summary['skipped']++; continue;
            }

            $norm = $this->normalizer->normalize($link);
            $force = (bool) env('INGEST_FORCE_CREATE', false);
            if (!$force && News::where('enlace', $norm)->exists()) {
                $this->log($s->id, $norm, 'SKIP_DUP', null, 'URL normalizada ya existe', null);
                $summary['skipped']++; continue;
            }

            $dupByMeta = News::where('source_id', $s->id)
                ->where('titulo', $title)
                ->when($pubAt, fn($q) => $q->whereDate('published_at', $pubAt->toDateString()))
                ->exists();
            if (!$force && $dupByMeta) {
                $this->log($s->id, $link, 'SKIP_DUP', null, 'Duplicado por título/fecha', null);
                $summary['skipped']++; continue;
            }

            $rb = $this->robots->mayFetch($link);
            if (!$rb['allow']) {
                $this->log($s->id, $link, 'ROBOTS_DISALLOW', null, 'Bloqueado por robots.txt', null);
                $summary['skipped']++; continue;
            }
            if (($rb['delay'] ?? 0) > 0) { sleep(min(5, (int)$rb['delay'])); }
            if ($s->crawl_delay > 0) { usleep($s->crawl_delay * 1000000); }

            $texto = $desc ?: '';
            $full  = $this->extractor->extract($link);
            if ($full && mb_strlen($full) > mb_strlen($texto)) { $texto = $full; }

            if (!$force && $texto) {
                $contentHash = hash('sha256', preg_replace('/\s+/', ' ', trim($texto)));
                if (News::where('content_sha256', $contentHash)->exists()) {
                    $this->log($s->id, $link, 'SKIP_DUP', null, 'Duplicado por hash de contenido', null);
                    $summary['skipped']++; continue;
                }
            }

            DB::beginTransaction();
            try {
                $sha = $texto ? hash('sha256', preg_replace('/\s+/', ' ', trim($texto))) : null;
                News::create([
                    'source_id'        => $s->id,
                    'titulo'           => Str::limit($title, 512),
                    'texto'            => $texto,
                    'enlace'           => $norm,
                    'content_sha256'   => $sha,
                    'status'           => 'pending',
                    'votos_real'       => 0,
                    'votos_fake'       => 0,
                    'total_votes'      => 0,
                    'effective_score'  => 0.0,
                    'published_at'     => $pubAt,
                    'first_seen_at'    => now(),
                ]);
                DB::commit();
                $this->log($s->id, $link, 'ITEM_CREATED', 200, null, null);
                $summary['created']++;
                $count++;
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->log($s->id, $link, 'ITEM_ERROR', null, $e->getMessage(), null);
                $summary['skipped']++;
            }
        }
        Log::info('Ingest source summary', ['source_id'=>$s->id,'created'=>$summary['created'],'skipped'=>$summary['skipped']]);
    }

    private function fetchRss(string $url): ?string
    {
        try {
            $res = $this->http->get($url);
            $code = $res->getStatusCode();
            if ($code === 429 || $code === 503) {
                $retry = (int) ($res->getHeaderLine('Retry-After') ?: 0);
                if ($retry > 0) { sleep(min(5, $retry)); }
                $res = $this->http->get($url);
                $code = $res->getStatusCode();
            }
            if ($code >= 400) return null;
            return (string) $res->getBody();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fetchRssSmart(string $url): ?string
    {
        $rss = $this->fetchRss($url);
        if ($rss && $this->looksLikeXmlFeed($rss)) {
            return $rss;
        }
        $fallback = $this->tryRssFallbacks($url);
        return ($fallback && $this->looksLikeXmlFeed($fallback)) ? $fallback : null;
    }

    private function looksLikeXmlFeed(string $text): bool
    {
        $t = ltrim($text);
        if ($t === '') return false;
        if (stripos($t, '<rss') !== false || stripos($t, '<feed') !== false) {
            return true;
        }
        if (stripos($t, '<!DOCTYPE html') !== false || stripos($t, '<html') !== false) {
            return false;
        }
        return false;
    }

    private function tryRssFallbacks(string $origUrl): ?string
    {
        $p = parse_url($origUrl);
        if (!$p || empty($p['host'])) return null;
        $host = strtolower($p['host']);

        $candidates = [];
        switch ($host) {

            case 'larazon.bo':
            case 'www.larazon.bo':

                $candidates = [
                    'https://www.larazon.bo/feed/',
                    'https://www.larazon.bo/?feed=rss2',
                    'https://larazon.bo/feed/',
                ];
                break;
            case 'opinion.com.bo':
            case 'www.opinion.com.bo':
                $candidates = [
                    'https://www.opinion.com.bo/feed/',
                    'https://www.opinion.com.bo/rss',
                ];
                break;
            case 'reduno.com.bo':
            case 'www.reduno.com.bo':
                $candidates = [
                    'https://www.reduno.com.bo/feed/',
                    'https://www.reduno.com.bo/?feed=rss2',
                    'https://www.reduno.com.bo/rss',
                    'https://www.reduno.com.bo/rss.xml',
                ];
                break;
            case 'hoybolivia.com':
            case 'www.hoybolivia.com':
                $candidates = [
                    'https://hoybolivia.com/rss.xml',
                    'https://hoybolivia.com/rss',
                    'https://www.hoybolivia.com/rss.xml',
                    'https://www.hoybolivia.com/rss',
                    'https://hoybolivia.com/?feed=rss2',
                ];
                break;
            case 'jornada.com.bo':
            case 'www.jornada.com.bo':
                $candidates = [
                    'https://jornada.com.bo/feed/',
                    'https://jornada.com.bo/?feed=rss2',
                    'https://www.jornada.com.bo/feed/',
                    'https://jornada.com.bo/rss',
                    'https://jornada.com.bo/rss.xml',
                ];
                break;
            case 'kawsachuncoca.com.bo':
            case 'www.kawsachuncoca.com.bo':
                $candidates = [
                    'https://kawsachuncoca.com.bo/feed',
                    'https://www.kawsachuncoca.com.bo/feed',
                    'https://kawsachuncoca.com.bo/?feed=rss2',
                ];
                break;
            default:
                return null;
        }

        foreach ($candidates as $u) {
            $rss = $this->fetchRss($u);
            if ($rss && $this->looksLikeXmlFeed($rss)) {
                return $rss;
            }
        }
        return null;
    }

    private function parseRssItems(string $xml): array
    {
        libxml_use_internal_errors(true);
        $feed = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (!$feed) return [];

        $items = [];
        // RSS 2.0
        if (isset($feed->channel->item)) {
            foreach ($feed->channel->item as $it) {
                $items[] = [
                    'title'       => (string) $it->title,
                    'link'        => (string) $it->link,
                    'description' => (string) ($it->description ?? ''),
                    'pubDate'     => (string) ($it->pubDate ?? ''),
                    'guid'        => (string) ($it->guid ?? ''),
                ];
            }
            return $items;
        }
        // Atom
        if (isset($feed->entry)) {
            foreach ($feed->entry as $it) {
                $link = '';
                foreach ($it->link as $l) {
                    $attrs = $l->attributes();
                    if (isset($attrs['href'])) { $link = (string) $attrs['href']; break; }
                }
                $items[] = [
                    'title'       => (string) $it->title,
                    'link'        => $link,
                    'description' => (string) ($it->summary ?? ''),
                    'pubDate'     => (string) ($it->updated ?? ''),
                ];
            }
        }
        return $items;
    }

    /**
     * Limpia HTML del snippet del feed y remueve boilerplate comÃºn.
     */
    private function cleanFeedSnippet(?string $html): string
    {
        if (!$html) return '';
        // Elimina imÃ¡genes y etiquetas bÃ¡sicas
        $h = preg_replace('/<img[^>]*>/i', '', (string)$html);
        // Quita todas las etiquetas HTML
        $text = trim(strip_tags($h));
        // Decodifica entidades
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Remueve boilerplate típico de WordPress
        $patterns = [
            '/\s*La entrada\s+.+?\s+se publicó primero en\s+.+?\.?\s*$/ui',
            '/\s*The post\s+.+?\s+appeared first on\s+.+?\.?\s*$/ui',
        ];
        foreach ($patterns as $re) {
            $text = preg_replace($re, '', $text);
        }
        // Colapsa espacios
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim($text);
    }

    /**
     * Intenta parsear una fecha RSS/Atom a Carbon; devuelve null si falla.
     */
    private function tryParseDate(?string $raw): ?Carbon
    {
        if (!$raw) return null;
        $raw = trim((string)$raw);
        if ($raw === '') return null;
        try {
            return Carbon::parse($raw);
        } catch (\Throwable $e) {
            $ts = @strtotime($raw);
            if ($ts !== false) {
                return Carbon::createFromTimestamp($ts);
            }
        }
        return null;
    }

    private function log(?int $sourceId, ?string $url, string $result, ?int $code, ?string $msg, ?int $itemsFound): void
    {
        $name = null;
        if ($sourceId) {
            $src = NewsSource::find($sourceId);
            $name = $src?->nombre;
        }

        // Mapea a enum aceptado por la tabla: OK | ERROR | robots_disallow
        $enumResult = match ($result) {
            'ROBOTS_DISALLOW'          => 'robots_disallow',
            'FEED_OK', 'ITEM_CREATED'  => 'OK',
            default                    => 'ERROR', // FEED_ERROR, ITEM_ERROR, SKIP_*
        };

        try {
            DB::table('scrape_log')->insert([
                'source_id' => $sourceId,
                'target_url'=> $url,
                'result'    => $enumResult,
                'http_code' => $code,
                'message'   => $msg ? mb_substr($msg, 0, 500) : null,
                'created_at'=> now(),
                'updated_at'=> now(),
            ]);
        } catch (\Throwable $e) {
            // no romper por logging
        }
    }
}


