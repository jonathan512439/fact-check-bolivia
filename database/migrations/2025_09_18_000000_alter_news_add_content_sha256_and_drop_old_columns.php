<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $t) {
            if (!Schema::hasColumn('news', 'content_sha256')) {
                $t->string('content_sha256', 64)->nullable()->index();
            }
        });

        // Rellenar content_sha256 para filas existentes (en lotes para evitar timeouts)
        $lastId = 0;
        do {
            $rows = DB::table('news')
                ->where('id', '>', $lastId)
                ->orderBy('id')
                ->limit(1000)
                ->get(['id','texto','content_sha256']);

            $count = $rows->count();
            foreach ($rows as $r) {
                $lastId = $r->id;
                if ($r->content_sha256) { continue; }
                $norm = trim(preg_replace('/\s+/', ' ', (string)($r->texto ?? '')));
                $sha  = $norm !== '' ? hash('sha256', $norm) : null;
                if ($sha) {
                    DB::table('news')->where('id', $r->id)->update(['content_sha256' => $sha]);
                }
            }
        } while ($count === 1000);

        // Eliminar columnas antiguas si existen
        Schema::table('news', function (Blueprint $t) {
            if (Schema::hasColumn('news', 'normalized_url')) {
                $t->dropColumn('normalized_url');
            }
            if (Schema::hasColumn('news', 'content_hash')) {
                $t->dropColumn('content_hash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $t) {
            // Volver a columnas antiguas solo si deseas soporte de rollback completo
            if (!Schema::hasColumn('news', 'content_hash')) {
                $t->string('content_hash', 64)->nullable()->index();
            }
            if (!Schema::hasColumn('news', 'normalized_url')) {
                $t->string('normalized_url', 2048)->nullable()->index();
            }
            if (Schema::hasColumn('news', 'content_sha256')) {
                $t->dropColumn('content_sha256');
            }
        });
    }
};

