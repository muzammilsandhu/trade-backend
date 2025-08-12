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
            Schema::create('deposits', function (Blueprint $table) {
            $table->uuid('id')->primary(); // cuid/uuid
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('method'); // card | bank_transfer | wallet
            $table->bigInteger('amount'); // cents
            $table->bigInteger('fee');    // cents
            $table->bigInteger('net');    // cents
            $table->string('status')->default('pending'); // pending|succeeded|failed|cancelled
            $table->string('reference')->unique(); // e.g. DEP-AB12CD
            $table->string('stripe_pi_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
