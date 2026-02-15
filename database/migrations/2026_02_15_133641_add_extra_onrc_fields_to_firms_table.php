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
            $table->string('euid')->nullable();
            $table->string('legal_form')->nullable();
            $table->string('parent_country')->nullable();
            $table->json('onrc_metadata')->nullable(); // For all other minor fields
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('firms', function (Blueprint $table) {
            $table->dropColumn(['euid', 'legal_form', 'parent_country', 'onrc_metadata']);
        });
    }
};
