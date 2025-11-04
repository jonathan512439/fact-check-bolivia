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
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'rep_alpha')) $t->unsignedInteger('rep_alpha')->default(2);
            if (!Schema::hasColumn('users', 'rep_beta'))  $t->unsignedInteger('rep_beta')->default(2);
            if (!Schema::hasColumn('users', 'rep_score')) $t->decimal('rep_score', 6, 4)->default(0.5)->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            foreach (['rep_alpha','rep_beta','rep_score'] as $c) {
                if (Schema::hasColumn('users', $c)) $t->dropColumn($c);
            }
        });
    }
};
