<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('nom');            // ex: BEFORONA
            $table->string('agence')->nullable();
            $table->string('telephone')->nullable();
            $table->string('email')->nullable();
            $table->string('siege')->nullable();
            $table->text('adresse')->nullable();
            $table->decimal('tarif_bp', 10, 2)->default(1500);  // Ar / m3 - Branchement Particulier
            $table->decimal('tarif_bs', 10, 2)->default(1200);  // Ar / m3 - Branchement Social
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
