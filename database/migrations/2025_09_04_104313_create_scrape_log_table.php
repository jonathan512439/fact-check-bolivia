<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('scrape_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('source_id')->nullable()->index();
            $t->string('target_url')->nullable();
            $t->enum('result', ['OK','ERROR','robots_disallow'])->index();
            $t->unsignedSmallInteger('http_code')->nullable();
            $t->string('message', 512)->nullable();
            $t->timestamps();

            $t->foreign('source_id')->references('id')->on('news_sources')->nullOnDelete();
        });
    }
    public function down(): void {
        Schema::dropIfExists('scrape_log');
    }
};
