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
       Schema::disableForeignKeyConstraints();
        // Fallback for some MySQL setups:
        try { DB::statement('SET FOREIGN_KEY_CHECKS=0'); } catch (\Throwable $e) {}

        // ===== DROP CHILD TABLES FIRST (they likely reference credit_accounts) =====
        foreach ([
            'credit_payments',
            'credit_reports',
            'credit_inquiries',
        ] as $tbl) {
            if (Schema::hasTable($tbl)) {
                Schema::dropIfExists($tbl);
            }
        }

        // ===== NOW DROP THE PARENT =====
        if (Schema::hasTable('credit_accounts')) {
            Schema::dropIfExists('credit_accounts');
        }

        // ===== OTHER OPTIONAL TABLES YOU MARKED AS UNUSED =====
        foreach ([
            'payout_profiles',   // only if you don't do withdrawals
            'sessions',          // only if not using session auth
            'jobs',
            'failed_jobs',
            'job_batches',
            'cache',
            'cache_locks',
        ] as $tbl) {
            if (Schema::hasTable($tbl)) {
                Schema::dropIfExists($tbl);
            }
        }

        // ===== DROP STRIPE COLUMNS FROM deposits, IF THEY EXIST =====
        if (Schema::hasTable('deposits')) {
            Schema::table('deposits', function (Blueprint $table) {
                if (Schema::hasColumn('deposits', 'stripe_pi_id')) {
                    $table->dropColumn('stripe_pi_id');
                }
                if (Schema::hasColumn('deposits', 'metadata')) {
                    $table->dropColumn('metadata');
                }
            });
        }

        // --- turn FKs back on ---
        try { DB::statement('SET FOREIGN_KEY_CHECKS=1'); } catch (\Throwable $e) {}
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         if (Schema::hasTable('deposits')) {
            Schema::table('deposits', function (Blueprint $table) {
                if (!Schema::hasColumn('deposits', 'stripe_pi_id')) {
                    $table->string('stripe_pi_id')->nullable();
                }
                if (!Schema::hasColumn('deposits', 'metadata')) {
                    $table->json('metadata')->nullable();
                }
            });
        }
    }
};
