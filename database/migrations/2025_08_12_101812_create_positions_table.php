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
        Schema::create('positions', function (Blueprint $t) {
      $t->id();
      $t->foreignId('user_id')->constrained()->cascadeOnDelete();
      $t->string('symbol');
      $t->decimal('qty', 24, 8);
      $t->bigInteger('avg_price_cents'); // keep in cents
      $t->bigInteger('last_cents')->default(0);
      $t->timestamps();
      $t->unique(['user_id','symbol']);
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    { Schema::dropIfExists('positions'); }
};
