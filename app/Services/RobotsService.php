<?php

namespace App\Services;

use Spatie\RobotsTxt\RobotsTxt;
use GuzzleHttp\Client;

/**
 * Consulta robots.txt y determina si es permitido hacer fetch de una URL.
 * Soporta allowlist por dominio y crawl delay.
 */
class RobotsService
{
    private Client $http;
    private string $ua;

    public function __construct()
    {
        $this->http = new Client([
            'timeout' => 6.0,
            'connect_timeout' => 3.0,
            'http_errors' => false,
        ]);
        $this->ua = env('CRAWLER_UA', 'FactCheckBot/1.0 (+https://example.test)');
    }

    /**
     * Determina permisos de fetch para una página concreta.
     * @param string $pageUrl URL objetivo
     * @return array{allow:bool, delay:int, source:(string|null)}
     */
    public function mayFetch(string $pageUrl): array
    {
        if (env('CRAWLER_IGNORE_ROBOTS', false)) {
            return ['allow'=>true, 'delay'=>0, 'source'=>'ignored_by_env'];
        }
        $base = $this->originFromUrl($pageUrl);
        if (!$base) return ['allow'=>true, 'delay'=>0, 'source'=>null];

        // Allowlist por dominio configurable (omite robots para dominios confiables)
        $host = parse_url($pageUrl, PHP_URL_HOST) ?: '';
        $allowlist = array_filter(array_map('trim', explode(',', (string) env('CRAWLER_ROBOTS_ALLOWLIST', ''))));
        foreach ($allowlist as $allowedDomain) {
            if ($allowedDomain !== '' && (str_ends_with($host, $allowedDomain) || $host === $allowedDomain)) {
                return ['allow'=>true, 'delay'=>0, 'source'=>'allowlisted'];
            }
        }

        $robotsUrl = rtrim($base, '/').'/robots.txt';
        try {
            $res = $this->http->get($robotsUrl, [
                'headers' => ['User-Agent' => $this->ua]
            ]);
            if ($res->getStatusCode() >= 400) {
                return ['allow'=>true, 'delay'=>0, 'source'=>null]; // sin robots => permitimos por defecto
            }
            $txt = (string)$res->getBody();
            $robots = RobotsTxt::parse($txt);

            $allow = $robots->allows($pageUrl, $this->ua);
            $delay = (int) ($robots->getCrawlDelay($this->ua) ?? 0);
            return ['allow'=>$allow, 'delay'=>$delay, 'source'=>$robotsUrl];
        } catch (\Throwable $e) {
            return ['allow'=>true, 'delay'=>0, 'source'=>null];
        }
    }

    /**
     * Extrae el origen (scheme+host[:port]) de una URL.
     */
    private function originFromUrl(string $url): ?string
    {
        $p = parse_url($url);
        if (!$p || empty($p['scheme']) || empty($p['host'])) return null;
        $port = isset($p['port']) ? ':'.$p['port'] : '';
        return $p['scheme'].'://'.$p['host'].$port;
    }
}
