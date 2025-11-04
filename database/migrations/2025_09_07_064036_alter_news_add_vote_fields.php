<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('news', function (Blueprint $t) {
            if (!Schema::hasColumn('news','votos_real'))       $t->unsignedInteger('votos_real')->default(0);
            if (!Schema::hasColumn('news','votos_fake'))       $t->unsignedInteger('votos_fake')->default(0);
            if (!Schema::hasColumn('news','total_votes'))      $t->unsignedInteger('total_votes')->default(0);
            if (!Schema::hasColumn('news','effective_score'))  $t->decimal('effective_score', 6, 4)->default(0);
            if (!Schema::hasColumn('news','status'))           $t->string('status', 20)->default('pending')->index();
            if (!Schema::hasColumn('news','etiqueta_ml'))      $t->string('etiqueta_ml', 20)->nullable();
            if (!Schema::hasColumn('news','confianza_ml'))     $t->decimal('confianza_ml', 6, 4)->nullable();
            if (!Schema::hasColumn('news','model_version'))    $t->string('model_version', 64)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('news', function (Blueprint $t) {
            $cols = ['votos_real','votos_fake','total_votes','effective_score','status','etiqueta_ml','confianza_ml','model_version'];
            foreach ($cols as $c) {
                if (Schema::hasColumn('news',$c)) $t->dropColumn($c);
            }
        });
    }
};
