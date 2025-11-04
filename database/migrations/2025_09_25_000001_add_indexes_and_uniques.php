<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        // news.enlace unique + helpful indexes
        if (Schema::hasColumn('news', 'enlace')) {
            try {
                DB::statement('ALTER TABLE `news` ADD UNIQUE KEY `news_enlace_unique` (`enlace`(191))');
            } catch (\Throwable $e) {
                // fallback a índice normal si falla
                try { DB::statement('CREATE INDEX `news_enlace_idx` ON `news` (`enlace`(191))'); } catch (\Throwable $e2) {}
            }
            try {
                DB::statement('CREATE INDEX `news_src_title_pub_idx` ON `news` (`source_id`, `titulo`(191), `published_at`)');
            } catch (\Throwable $e) {}
        }

        // news_sources.url unique
        if (Schema::hasColumn('news_sources', 'url')) {
            try {
                DB::statement('ALTER TABLE `news_sources` ADD UNIQUE KEY `news_sources_url_unique` (`url`(191))');
            } catch (\Throwable $e) {
                try { DB::statement('CREATE INDEX `news_sources_url_idx` ON `news_sources` (`url`(191))'); } catch (\Throwable $e2) {}
            }
        }
    }
    public function down(): void {
        try { DB::statement('ALTER TABLE `news` DROP INDEX `news_enlace_unique`'); } catch (\Throwable $e) {}
        try { DB::statement('DROP INDEX `news_enlace_idx` ON `news`'); } catch (\Throwable $e) {}
        try { DB::statement('DROP INDEX `news_src_title_pub_idx` ON `news`'); } catch (\Throwable $e) {}
        try { DB::statement('ALTER TABLE `news_sources` DROP INDEX `news_sources_url_unique`'); } catch (\Throwable $e) {}
        try { DB::statement('DROP INDEX `news_sources_url_idx` ON `news_sources`'); } catch (\Throwable $e) {}
    }
};
