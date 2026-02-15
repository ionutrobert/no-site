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
        Schema::create('firms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('cui')->nullable();
            $table->string('county')->nullable();
            $table->string('location')->nullable();
            $table->boolean('has_website')->default(false);
            $table->string('website_url')->nullable();
            $table->integer('website_age')->nullable();
            $table->json('contacts_json')->nullable();
            $table->integer('score')->default(0);
            $table->string('source')->default('listafirme');
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('firms');
    }
};
