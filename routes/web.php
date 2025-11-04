<?php

require __DIR__.'/web/auth.php';
require __DIR__.'/web/news.php';
require __DIR__.'/web/moderation.php';

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use App\Services\IngestService;

// Endpoint HTTP para cron externo (p.ej. InfinityFree o servicios como cron-job.org)
// Uso: GET /cron/ingest?key=CRON_SECRET[&limit=30]
// Protegido con un token simple en .env (CRON_SECRET)
Route::get('/cron/ingest', function (Request $request, IngestService $ingest) {
    $key = (string) $request->query('key', '');
    abort_unless($key !== '' && hash_equals($key, (string) env('CRON_SECRET')), 403, 'Forbidden');

    $limit = (int) $request->query('limit', 30);
    $stats = $ingest->run($limit);
    Log::info('cron.ingest', $stats);
    return response()->json(['ok'=>true, 'stats'=>$stats]);
})->name('cron.ingest');
