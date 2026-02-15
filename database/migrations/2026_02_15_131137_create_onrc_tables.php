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
        // Main Firms table from OD_FIRME.CSV
        Schema::create('onrc_firms', function (Blueprint $table) {
            $table->id();
            $table->string('cui')->nullable()->index();
            $table->string('name')->index();
            $table->string('reg_com')->unique()->index();
            $table->date('registration_date')->nullable();
            $table->string('euid')->nullable();
            $table->string('legal_form')->nullable();
            $table->string('adr_tara')->nullable();
            $table->string('county')->nullable()->index();
            $table->string('city')->nullable()->index();
            $table->string('street')->nullable();
            $table->string('street_nr')->nullable();
            $table->string('block')->nullable();
            $table->string('scara')->nullable();
            $table->string('etaj')->nullable();
            $table->string('apartament')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('sector')->nullable();
            $table->text('address_full')->nullable();
            $table->string('website')->nullable();
            $table->string('parent_country')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        // Legal Representatives from OD_REPREZENTANTI_LEGALI.CSV
        Schema::create('onrc_representatives', function (Blueprint $table) {
            $table->id();
            $table->string('reg_com')->index();
            $table->string('name')->index();
            $table->string('role')->nullable();
            $table->string('birth_date')->nullable();
            $table->string('birth_city')->nullable();
            $table->string('birth_county')->nullable();
            $table->string('birth_country')->nullable();
            $table->string('city')->nullable();
            $table->string('county')->nullable();
            $table->string('country')->nullable();
            $table->timestamps();

            $table->foreign('reg_com')->references('reg_com')->on('onrc_firms')->onDelete('cascade');
        });

        // CAEN Activities from OD_CAEN_AUTORIZAT.CSV
        Schema::create('onrc_caen', function (Blueprint $table) {
            $table->id();
            $table->string('reg_com')->index();
            $table->string('code')->index();
            $table->string('description', 500)->nullable();
            $table->boolean('is_main')->default(false);
            $table->timestamps();

            $table->foreign('reg_com')->references('reg_com')->on('onrc_firms')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onrc_caen');
        Schema::dropIfExists('onrc_representatives');
        Schema::dropIfExists('onrc_firms');
    }
};
