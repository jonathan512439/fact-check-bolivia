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
        Schema::create('model_metadata', function (Blueprint $table) {
            $table->uuid('model_id')->primary();
            $table->string('version', 64);
            $table->dateTime('trained_at');
            $table->date('train_from')->nullable();
            $table->date('train_to')->nullable();
            $table->float('f1')->nullable();
            $table->float('precision')->nullable();
            $table->float('recall')->nullable();
            $table->float('auc_roc')->nullable();
            $table->string('artifact_url', 1024)->nullable();
            $table->json('params')->nullable();
            $table->unsignedInteger('seed')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_metadata');
    }
};
