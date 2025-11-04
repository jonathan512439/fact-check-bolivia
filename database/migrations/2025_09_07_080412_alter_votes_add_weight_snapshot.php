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
        Schema::table('votes', function (Blueprint $t) {
            if (!Schema::hasColumn('votes','weight_at_vote')) $t->decimal('weight_at_vote', 6, 4)->nullable();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::table('votes', function (Blueprint $t) {
            if (Schema::hasColumn('votes','weight_at_vote')) $t->dropColumn('weight_at_vote');
        });
    }
};
