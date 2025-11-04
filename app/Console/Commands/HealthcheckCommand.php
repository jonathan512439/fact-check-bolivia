<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class HealthcheckCommand extends Command
{
    protected $signature = 'alerts:check {--hours=24}';
    protected $description = 'Verifica salud de ML e ingesta; deja alertas en logs.';

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $ok = true;

        // 1) ML vivo
        $mlUrl = rtrim(config('services.ml.url', env('ML_SERVICE_URL','')), '/');
        if ($mlUrl) {
            try {
                $cli = new Client(['timeout'=>5,'connect_timeout'=>3,'http_errors'=>false]);
                $res = $cli->get($mlUrl . '/health'); // si no existe, prueba /predict con payload corto
                if ($res->getStatusCode() !== 200) {
                    $ok = false;
                    Log::warning('ALERT: ML healthcheck non-200', ['code'=>$res->getStatusCode()]);
                    $this->warn('ML: no-200');
                } else {
                    $this->info('ML: OK');
                }
            } catch (\Throwable $e) {
                $ok = false;
                Log::error('ALERT: ML healthcheck error', ['msg'=>$e->getMessage()]);
                $this->error('ML: ERROR');
            }
        } else {
            $this->warn('ML: sin URL configurada');
        }

        // 2) Ingesta: noticias en últimas N horas
        $newsCount = (int) DB::table('news')->where('created_at','>=', now()->subHours($hours))->count();
        if ($newsCount === 0) {
            $ok = false;
            Log::warning('ALERT: No hay noticias nuevas en el periodo', ['hours'=>$hours]);
            $this->warn('Ingesta: 0 items');
        } else {
            $this->info("Ingesta: {$newsCount} items en {$hours}h");
        }

        // 3) Votos en últimas N horas
        $votesCount = (int) DB::table('votes')->where('created_at','>=', now()->subHours($hours))->count();
        if ($votesCount === 0) {
            Log::notice('OBS: 0 votos en el periodo', ['hours'=>$hours]);
            $this->line('Votos: 0 en el periodo');
        } else {
            $this->info("Votos: {$votesCount} en {$hours}h");
        }

        $this->line($ok ? 'OK' : 'ALERTS RAISED');
        return $ok ? self::SUCCESS : self::FAILURE;
    }
}

