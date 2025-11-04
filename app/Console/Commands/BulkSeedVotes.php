<?php

namespace App\Console\Commands;

use App\Models\News;
use App\Models\User;
use App\Models\Vote;
use App\Services\NewsDomainService;
use App\Services\ReputationService;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BulkSeedVotes extends Command
{
    protected $signature = 'fcb:votes:seed
        {--min=50 : Mínimo de votos por noticia}
        {--ratio-real=0.5 : Probabilidad de votar "Real" (0..1)}
        {--users=1000 : Tamaño deseado del pool de usuarios}
        {--bias=none : none|ml — sesgar votos según etiqueta_ml}
        {--news-id=* : IDs específicos de news a procesar}';

    protected $description = 'Genera votos masivos para cada noticia hasta alcanzar un mínimo por noticia, evitando duplicados y recalculando métricas.';

    public function handle(): int
    {
        $minVotes   = (int) $this->option('min');
        $ratioReal  = max(0.0, min(1.0, (float) $this->option('ratio-real')));
        $poolTarget = (int) $this->option('users');
        $bias       = (string) $this->option('bias');
        $idsFilter  = (array) $this->option('news-id');

        $this->info("Config => min={$minVotes}, ratioReal={$ratioReal}, users={$poolTarget}, bias={$bias}");

        // 1) Asegurar pool de usuarios suficiente (no admin)
        $existingPool = User::query()
            ->where(function ($q) {
                $q->whereNull('rol')->orWhere('rol', '!=', 'admin');
            })
            ->pluck('id')
            ->all();

        $missing = max(0, $poolTarget - count($existingPool));
        if ($missing > 0) {
            $this->info("Creando {$missing} usuarios de apoyo...");
            // Crear en lotes para evitar consumo de memoria
            $chunk = 1000;
            $createdIds = [];
            for ($i = 0; $i < $missing; $i += $chunk) {
                $n = min($chunk, $missing - $i);
                $batch = User::factory()->count($n)->create(['rol' => 'user']);
                foreach ($batch as $u) { $createdIds[] = $u->id; }
            }
            $existingPool = array_values(array_unique(array_merge($existingPool, $createdIds)));
        }
        $this->info('Pool de usuarios disponible: '.count($existingPool));

        // 2) Iterar noticias en chunks
        $query = News::query()->select(['id','etiqueta_ml']);
        if (!empty($idsFilter)) {
            $query->whereIn('id', $idsFilter);
        }

        $repSvc  = new ReputationService();
        $newsSvc = new NewsDomainService();

        $totalNews = (clone $query)->count('id');
        $this->info("Noticias a procesar: {$totalNews}");

        $processed = 0;
        $totalVotesCreated = 0;

        $query->orderBy('id')->chunkById(200, function ($newsChunk) use (&$processed, $minVotes, $ratioReal, $bias, $existingPool, $repSvc, $newsSvc, &$totalVotesCreated) {
            foreach ($newsChunk as $news) {
                $processed++;

                $currentCount = Vote::where('news_id', $news->id)->count();
                if ($currentCount >= $minVotes) {
                    $this->line("#{$news->id}: ya tiene {$currentCount} votos (>= {$minVotes}) — skip");
                    continue;
                }

                $need = $minVotes - $currentCount;

                // Usuarios que ya votaron esta noticia
                $already = Vote::where('news_id', $news->id)->pluck('user_id')->all();
                $available = array_values(array_diff($existingPool, $already));

                if ($need > count($available)) {
                    $this->warn("#{$news->id}: Solo hay ".count($available)." usuarios disponibles, se crearán ".($need - count($available))." usuarios adicionales");
                    // Crear usuarios adicionales específicos
                    $batch = User::factory()->count($need - count($available))->create(['rol' => 'user']);
                    $moreIds = $batch->pluck('id')->all();
                    $available = array_merge($available, $moreIds);
                }

                // Elegir N usuarios al azar sin repetición
                $selected = $this->randomSample($available, $need);

                DB::transaction(function () use ($selected, $news, $ratioReal, $bias, $repSvc, &$totalVotesCreated) {
                    foreach ($selected as $uid) {
                        $user = User::find($uid);
                        if (!$user) { continue; }

                        $pReal = $ratioReal;
                        if ($bias === 'ml' && in_array($news->etiqueta_ml, ['Real','Fake'], true)) {
                            // Sesgo suave hacia etiqueta_ml si existe
                            $pReal = $news->etiqueta_ml === 'Real' ? max($pReal, 0.7) : min($pReal, 0.3);
                        }
                        $valor = (mt_rand() / mt_getrandmax()) < $pReal ? 1 : 0;

                        $weight = $repSvc->currentWeight($user);

                        $vote = new Vote([
                            'news_id' => $news->id,
                            'user_id' => $uid,
                            'valor'   => $valor,
                        ]);
                        // snapshot de reputación al momento del voto (si la columna existe)
                        try { $vote->weight_at_vote = $weight; } catch (\Throwable $e) {}

                        try {
                            $vote->save();
                            $totalVotesCreated++;
                        } catch (\Throwable $e) {
                            // Evitar romper por unique (news_id,user_id)
                        }
                    }
                });

                // Recalcular métricas/estado de la noticia
                try { $newsSvc->recomputeCountersAndStatus($news); } catch (\Throwable $e) {}

                $this->line("#{$news->id}: +{$need} votos añadidos");
            }
        });

        $this->info("Listo. Noticias procesadas: {$processed}. Votos creados: {$totalVotesCreated}.");
        return self::SUCCESS;
    }

    /**
     * Devuelve una muestra aleatoria de tamaño $n del array $arr (sin repetición).
     * Si $n >= count($arr), devuelve el array barajado completo.
     */
    private function randomSample(array $arr, int $n): array
    {
        $count = count($arr);
        if ($n >= $count) {
            shuffle($arr);
            return $arr;
        }
        $keys = array_rand($arr, $n);
        if (!is_array($keys)) { $keys = [$keys]; }
        $out = [];
        foreach ($keys as $k) { $out[] = $arr[$k]; }
        return $out;
    }
}

