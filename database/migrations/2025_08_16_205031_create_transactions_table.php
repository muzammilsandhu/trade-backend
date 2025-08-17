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

            $t->string('reference')->unique();
            $t->unsignedBigInteger('amount');
            $t->char('currency', 3)->default('PKR');
            $t->string('status')->default('pending'); // pending | paid | failed | refunded
            $t->string('gateway');                    // safepay | payfast | etc
            $t->string('gateway_payment_id')->nullable();

            $t->timestamps();

            $t->index('status');
            $t->index('gateway');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
