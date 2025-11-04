<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('news_sources', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->enum('tipo', ['rss','api'])->default('rss');
            $t->string('url'); // RSS URL
            $t->boolean('allow_fetch')->default(true);
            $t->unsignedInteger('crawl_delay')->default(2); // seg
            $t->string('robots_txt_url')->nullable(); // opcional
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('news_sources');
    }
};
