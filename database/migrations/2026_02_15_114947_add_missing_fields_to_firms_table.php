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
        Schema::table('firms', function (Blueprint $table) {
            if (!Schema::hasColumn('firms', 'reg_com')) {
                $table->string('reg_com')->nullable()->after('cui');
            }
            if (!Schema::hasColumn('firms', 'phone')) {
                $table->string('phone')->nullable()->after('location');
            }
            if (!Schema::hasColumn('firms', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('firms', 'status')) {
                $table->string('status')->default('active');
            }
            if (!Schema::hasColumn('firms', 'caen')) {
                $table->string('caen')->nullable();
            }
            if (!Schema::hasColumn('firms', 'founded_at')) {
                $table->string('founded_at')->nullable();
            }
            if (!Schema::hasColumn('firms', 'activity_description')) {
                $table->text('activity_description')->nullable();
            }
            if (!Schema::hasColumn('firms', 'legal_representatives')) {
                $table->text('legal_representatives')->nullable();
            }
            if (!Schema::hasColumn('firms', 'representatives_json')) {
                $table->json('representatives_json')->nullable();
            }
            if (!Schema::hasColumn('firms', 'financial_summary')) {
                $table->json('financial_summary')->nullable();
            }
            if (!Schema::hasColumn('firms', 'profile_url')) {
                $table->string('profile_url')->nullable();
            }
            if (!Schema::hasColumn('firms', 'enrichment_errors')) {
                $table->json('enrichment_errors')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('firms', function (Blueprint $table) {
            //
        });
    }
};
