
<?php

//namespace App\Console\Commands;


use Illuminate\Console\Command;
use App\Services\IngestService;
use App\Jobs\IngestSourceJob;
use App\Models\NewsSource;

class FetchNewsCommand extends Command
{
    
    protected $signature = 'news:fetch {--limit=50} {--queue}';

    protected $description = 'Descarga noticias desde fuentes RSS y registra resultados.';

    public function handle(IngestService $ingest): int
    {
        $limit = (int) $this->option('limit');
        $useQueue = (bool) ($this->option('queue') ?: env('INGEST_USE_QUEUE', false));

        $this->info("Iniciando ingesta de noticias (máximo {$limit} por fuente)…");

        try {
            if ($useQueue) {
                $sources = NewsSource::where('allow_fetch', true)->pluck('id');
                foreach ($sources as $id) {
                    IngestSourceJob::dispatch($id, $limit);
                }
                $this->info('Trabajos de ingesta encolados por fuente.');
                return self::SUCCESS;
            }

            $stats = $ingest->run($limit);

            $this->info("Fuentes procesadas: {$stats['sources']}");
            $this->info("Creadas: {$stats['created']}");
            $this->info("Omitidas: {$stats['skipped']}");
            $this->info('✔ Ingesta completada.');
        } catch (\Throwable $e) {
            $this->error("Error en la ingesta: " . $e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
