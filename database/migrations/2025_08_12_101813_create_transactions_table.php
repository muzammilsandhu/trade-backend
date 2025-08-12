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
        Schema::create('transactions', function (Blueprint $t) {
      $t->id();
      $t->foreignId('user_id')->constrained()->cascadeOnDelete();
      $t->timestamp('time')->useCurrent();
      $t->string('type');   // Deposit | Withdrawal | Dividend | Trade
      $t->string('method'); // Market / Limit / etc
      $t->bigInteger('amount_cents'); // + credit, - debit
      $t->string('status'); // pending | completed | failed
      $t->text('note')->nullable();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    { Schema::dropIfExists('transactions'); }
};
