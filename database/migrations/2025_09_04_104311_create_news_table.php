<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table) {
        $table->id();
        $table->foreignId('source_id')->constrained('news_sources');
        $table->foreignId('user_id')->nullable()->constrained('users');
        $table->text('titulo');
        $table->mediumText('texto');
        $table->string('enlace', 2048); // URL normalizada final
        $table->string('content_sha256', 64)->nullable()->index();
        $table->string('status', 20)->default('pending');
        $table->unsignedInteger('total_votes')->default(0);
        $table->float('effective_score')->default(0);
        $table->enum('etiqueta_ml', ['Real','Fake'])->nullable();
        $table->float('confianza_ml')->nullable();
        $table->string('model_version', 64)->nullable();
        $table->dateTime('fecha_subida')->nullable();
        $table->dateTime('published_at')->nullable();
        $table->dateTime('first_seen_at')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};

