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
      Schema::create('audit_log', function (Blueprint $table) {
         $table->id();
         $table->foreignId('actor_user_id')->nullable()->constrained('users');
         $table->string('event_type', 64);
         $table->string('entity', 64);
         $table->unsignedBigInteger('entity_id');
         $table->json('payload')->nullable();
         $table->timestamps();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
