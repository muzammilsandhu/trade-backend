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
        if (!Schema::hasTable('payout_profiles')) {
      Schema::create('payout_profiles', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
        $t->string('bank_name')->nullable();
        $t->string('account_name')->nullable();
        $t->string('account_number_masked')->nullable();
        $t->string('routing_masked')->nullable();
        // (optional) store encrypted full values; comment out if you won’t keep them
        $t->text('account_number_enc')->nullable();
        $t->text('routing_enc')->nullable();

        $t->string('currency')->default('USD');
        $t->boolean('verified')->default(false);
        $t->timestamps();
      });
    }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payout_profiles');
    }
};
