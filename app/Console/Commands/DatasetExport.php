<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use App\Models\News;

class DatasetExport extends Command
{
    protected $signature = 'dataset:export {--only-labeled : Solo items con etiqueta de comunidad} {--output=}';
    protected $description = 'Exporta un CSV del dataset a storage/app/exports';

    public function handle(): int
    {
        $onlyLabeled = (bool) $this->option('only-labeled');
        $outputOpt   = $this->option('output');

        // Asegura carpeta
        Storage::makeDirectory('exports');

        $filename = $outputOpt ?: 'exports/dataset_'.now()->format('Ymd_His').'.csv';
        $path = Storage::path($filename);

        $this->info('Generando: '.$path);

        $fh = fopen($path, 'w');
        if (!$fh) {
            $this->error('No se pudo abrir el archivo para escritura');
            return self::FAILURE;
        }

        // Cabecera
        fputcsv($fh, [
            'id', 'source_id', 'titulo', 'texto', 'enlace',
            'status', 'total_votes', 'effective_score', 'etiqueta_final',
            'etiqueta_ml', 'confianza_ml', 'model_version',
            'published_at', 'first_seen_at', 'created_at'
        ]);

        $q = News::query()->orderBy('id');
        if ($onlyLabeled) {
            // Consideramos "etiquetado" lo que alcanzó consenso comunitario
            $q->where('status', 'community');
        }

        $count = 0;
        $q->chunk(1000, function ($chunk) use (&$count, $fh) {
            foreach ($chunk as $n) {
                $label = null;
                if ($n->status === 'community') {
                    $label = ($n->effective_score >= 0.5) ? 'Real' : 'Fake';
                }

                fputcsv($fh, [
                    $n->id,
                    $n->source_id,
                    // Trunca para evitar CSV gigantes, ajustar según necesidad
                    mb_substr((string)$n->titulo, 0, 500),
                    mb_substr((string)$n->texto, 0, 5000),
                    (string)$n->enlace,
                    (string)$n->status,
                    (int)$n->total_votes,
                    (string)$n->effective_score,
                    $label,
                    $n->etiqueta_ml,
                    $n->confianza_ml,
                    $n->model_version,
                    optional($n->published_at)->toDateTimeString(),
                    optional($n->first_seen_at)->toDateTimeString(),
                    optional($n->created_at)->toDateTimeString(),
                ]);
                $count++;
            }
        });

        fclose($fh);
        $this->info("Filas exportadas: {$count}");
        $this->info('Archivo: '.$path);
        return self::SUCCESS;
    }
}

