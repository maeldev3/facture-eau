<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_taxes', function (Blueprint $table) {
            $table->id();
            // NULL = configuration globale par défaut ; sinon spécifique à un site
            $table->foreignId('site_id')->nullable()->constrained('sites')->cascadeOnDelete();
            $table->decimal('taux_renouvellement', 5, 2)->default(2);       // %
            $table->decimal('taux_assainissement', 5, 2)->default(2);       // %
            $table->decimal('taux_branchement_social', 5, 2)->default(2);   // %
            $table->decimal('taux_taxe_communale', 5, 2)->default(6);       // % - clients solvables uniquement
            $table->decimal('taux_compte_commun', 5, 2)->default(2);        // % - clients solvables uniquement
            $table->decimal('taux_sur_consommation', 5, 2)->default(20);    // % au-delà du seuil (BP)
            $table->decimal('seuil_sur_consommation', 10, 2)->default(10);  // m3
            $table->decimal('location_compteur', 10, 2)->default(2500);    // Ar
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_taxes');
    }
};
