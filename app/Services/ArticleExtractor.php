<?php

namespace App\Services;

use GuzzleHttp\Client;
use Symfony\Component\DomCrawler\Crawler;
use andreskrey\Readability\Readability;
use andreskrey\Readability\Configuration as ReadabilityConfig;

/**
 * Descarga HTML de una página y extrae el cuerpo del artículo.
 * Estrategias: Readability -> selectores comunes -> meta description -> body plano.
 */
class ArticleExtractor
{
    private Client $http;

    public function __construct()
    {
        $this->http = new Client([
            'timeout'         => (float) env('EXTRACT_HTTP_TIMEOUT', 10),
            'connect_timeout' => (float) env('EXTRACT_CONNECT_TIMEOUT', 5),
            'headers'         => [
                // Un UA razonable para que algunos sitios sirvan el HTML completo
                'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124 Safari/537.36',
                // Prioriza fuerte el español para evitar variantes en inglés
                'Accept-Language' => 'es-419,es-ES;q=0.95,es;q=0.9,en;q=0.3',
            ],
            'http_errors'     => false,
        ]);
    }

    /**
     * Descarga el HTML crudo de una URL.
     */
    public function fetchHtml(string $url): ?string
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

            $body = (string) $res->getBody();
            if ($body === '') return null;

            // Normaliza a UTF-8 si es necesario
            $enc = mb_detect_encoding($body, ['UTF-8','ISO-8859-1','Windows-1252'], true);
            if ($enc && strtoupper($enc) !== 'UTF-8') {
                $body = mb_convert_encoding($body, 'UTF-8', $enc);
            }
            return $body;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Extrae el texto principal del artículo con múltiples estrategias.
     * Devuelve texto limpio (sin HTML) o null si falla.
     */
    public function extract(string $url): ?string
    {
        $html = $this->fetchHtml($url);
        if (!$html) return null;

        // 1) Readability (mejor calidad en general)
        $text = $this->readabilityExtract($html, $url);
        if ($this->looksGood($text)) {
            return $this->postClean($text);
        }

        // 2) DomCrawler + selectores comunes (plan B)
        $text = $this->domCrawlerExtract($html);
        if ($this->looksGood($text)) {
            return $this->postClean($text);
        }

        // 3) OG/Meta description como último fallback
        $text = $this->metaExtract($html);
        if ($this->looksGood($text, 120)) {
            return $this->postClean($text);
        }

        // 4) Texto plano básico del body (peor calidad, pero algo)
        $text = $this->plainBodyExtract($html);
        if ($this->looksGood($text, 200)) {
            return $this->postClean($text);
        }

        return null;
    }

    private function readabilityExtract(string $html, string $url): ?string
    {
        try {
            $config = new ReadabilityConfig([
                'fixRelativeURLs' => true,
                'originalURL'     => $url,
                'summonCthulhu'   => false, // más conservador
            ]);
            $readability = new Readability($config);
            $readability->parse($html);

            $content = $readability->getContent(); // HTML del artículo
            if (!$content) return null;

            // Limpia etiquetas no deseadas
            $crawler = new Crawler($content);
            $this->stripNodes($crawler, ['script','style','noscript','form','iframe','header','footer','nav','aside','figcaption','button']);
            $text = $crawler->text(null, true);
            return $text ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function domCrawlerExtract(string $html): ?string
    {
        try {
            $crawler = new Crawler($html);

            // Elimina ruido global antes de seleccionar
            $this->stripNodes($crawler, ['script','style','noscript','form','iframe','header','footer','nav','aside','button']);

            // Selectores típicos de cuerpo
            $selectors = [
                'article',
                'main article',
                'div[itemprop="articleBody"]',
                'div.post-content',
                'div.entry-content',
                'div#content',
                'div.article-body',
                'section.article-body',
                // adicionales comunes en medios bolivianos
                'div#articleContent',
                'div.article__body',
                'div.note-body',
                'div.cuerpo-nota',
                'div.single-content',
            ];

            foreach ($selectors as $sel) {
                $nodes = $crawler->filter($sel);
                if ($nodes->count() > 0) {
                    // Toma el mayor bloque de texto
                    $bestText = '';
                    foreach ($nodes as $node) {
                        $c = new Crawler($node);
                        $t = trim($c->text(null, true));
                        if (mb_strlen($t) > mb_strlen($bestText)) {
                            $bestText = $t;
                        }
                    }
                    if ($bestText !== '') return $bestText;
                }
            }

            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function metaExtract(string $html): ?string
    {
        try {
            $crawler = new Crawler($html);
            $cands = [
                'meta[name="description"]',
                'meta[property="og:description"]',
                'meta[name="twitter:description"]',
            ];
            foreach ($cands as $sel) {
                $node = $crawler->filter($sel);
                if ($node->count() > 0) {
                    $content = $node->attr('content') ?? '';
                    $content = trim(html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($content !== '') return $content;
                }
            }
            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function plainBodyExtract(string $html): ?string
    {
        try {
            $crawler = new Crawler($html);
            $this->stripNodes($crawler, ['script','style','noscript','form','iframe','header','footer','nav','aside']);
            $body = $crawler->filter('body');
            if ($body->count() === 0) return null;

            $text = trim($body->text(null, true));
            return $text ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function stripNodes(Crawler $crawler, array $selectors): void
    {
        foreach ($selectors as $sel) {
            foreach ($crawler->filter($sel) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        // elimina comentarios HTML
        $xpath = new \DOMXPath($crawler->getNode(0)->ownerDocument ?? new \DOMDocument());
        foreach ($xpath->query('//comment()') as $comment) {
            $comment->parentNode?->removeChild($comment);
        }
    }

    private function postClean(?string $text): ?string
    {
        if (!$text) return null;
        // colapsa espacios, normaliza saltos de línea y decodifica entidades
        $t = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = preg_replace("/[ \t]+/", ' ', $t);
        $t = preg_replace("/\n{3,}/", "\n\n", $t);
        $t = trim($t);
        // corta basura residual demasiado larga sin puntuación
        return $t !== '' ? $t : null;
    }

    private function looksGood(?string $text, int $minLen = 400): bool
    {
        if (!$text) return false;
        $len = mb_strlen($text);
        if ($len < $minLen) return false;

        // Heurística: debe contener cierta puntuación
        $hasPunct = (bool) preg_match('/[\.!?;:,]/u', $text);
        return $hasPunct || $len > ($minLen * 2);
    }
}
