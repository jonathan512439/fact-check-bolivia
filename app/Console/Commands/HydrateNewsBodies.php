<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\News;
use App\Services\ArticleExtractor;

class HydrateNewsBodies extends Command
{
    protected $signature = 'news:hydrate {--limit=50} {--min-len=300}';
    protected $description = 'Extrae el cuerpo completo para noticias con texto corto y actualiza la DB.';

    public function handle(ArticleExtractor $extractor): int
    {
        $limit  = (int) $this->option('limit');
        $minLen = (int) $this->option('min-len');

        $q = News::query()
            ->whereNotNull('enlace')
            ->whereRaw('CHAR_LENGTH(COALESCE(texto,"")) < ?', [$minLen])
            ->orderByDesc('id')
            ->limit($limit);

        $items = $q->get();
        $this->info("Procesando {$items->count()} noticias…");

        foreach ($items as $n) {
            $this->line("• #{$n->id} {$n->titulo}");
            $full = $extractor->extract($n->enlace);
            if ($full && mb_strlen($full) > mb_strlen((string)$n->texto)) {
                $n->texto = $full;
                $n->save();
                $this->info("  ✓ Actualizada (len=" . mb_strlen($full) . ")");
            } else {
                $this->warn("  – Sin mejora");
            }
        }
        $this->info('Listo.');
        return self::SUCCESS;
    }
}
